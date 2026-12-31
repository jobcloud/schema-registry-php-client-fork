# no buildin rules and variables
MAKEFLAGS =+ -rR --warn-undefined-variables

.PHONY: clean code-check fix-code-style mago-fix mago-lint mago-format-check mago-analysis mago-check mago-baseline \
	infection-testing test test-integration coverage install-dependencies update-dependencies help \
	docker install-phars platform platform-logs
.DEFAULT_GOAL := test

CONFLUENT_VERSION ?= 7.5.0
CONFLUENT_NETWORK_SUBNET ?= 172.68.0.0/24
CONFLUENT_NETWORK_GATEWAY ?= 172.68.0.1
SCHEMA_REGISTRY_IPV4 ?= 172.68.0.103
KAFKA_BROKER_IPV4 ?= 172.68.0.102
ZOOKEEPER_IPV4 ?= 172.68.0.101
PLATFORM_NETWORK ?= schema-registry-php-client-net
COMPOSER ?= bin/composer.phar
COMPOSER_VERSION ?= 2.10.3
COMPOSER_STABILITY ?= --prefer-stable
MAGO ?= bin/mago
MAGO_VERSION ?= 1.74.0
MAGO_ARCH ?= $(subst arm64,aarch64,$(shell uname -m))
# mago runs inside the Alpine based PHP image, therefore always the Linux musl build
MAGO_RUN = PHP_VERSION=$(PHP_VERSION) DOCKER_ENTRYPOINT=$(MAGO) $(PHP)
PHP_CS_FIXER ?= bin/php-cs-fixer.phar
PHP_CS_FIXER_VERSION ?= 3.95.33
PHPUNIT ?= vendor/bin/phpunit
INFECTION ?= vendor/bin/infection
PHP ?= bin/php
PHP_VERSION ?= 8.3
COVERAGE_MIN ?= 100
XDEBUG_VERSION ?= 3.4.0
XDEBUG_OPTIONS ?= -d xdebug.mode=off
PHPCSFIXER_FIX = PHP_VERSION=$(PHP_VERSION) $(PHP) $(XDEBUG_OPTIONS) $(PHP_CS_FIXER) fix --config=.php-cs-fixer.php -v --diff --using-cache=no
PHPCSFIXER_CHECK = $(PHPCSFIXER_FIX) --dry-run
export

docker:
	DOCKER_BUILDKIT=1 docker build \
	  --build-arg PHP_VERSION=$(PHP_VERSION) \
	  --build-arg XDEBUG_VERSION=$(XDEBUG_VERSION) \
	  -t schema-registry-client:$(PHP_VERSION) \
	  -f Dockerfile \
	  .

install-dependencies:
	PHP_VERSION=$(PHP_VERSION) $(PHP) $(XDEBUG_OPTIONS) $(COMPOSER) install --no-interaction --no-progress --no-scripts

update-dependencies:
	PHP_VERSION=$(PHP_VERSION) $(PHP) $(XDEBUG_OPTIONS) $(COMPOSER) update --no-interaction --no-progress --no-scripts $(COMPOSER_STABILITY)

code-check: mago-check
	$(PHPCSFIXER_CHECK)

fix-code-style:
	$(PHPCSFIXER_FIX)
	$(MAKE) mago-fix

mago-check: mago-lint mago-analysis mago-format-check

mago-lint:
	$(MAGO_RUN) lint

mago-analysis:
	$(MAGO_RUN) analyze

mago-format-check:
	$(MAGO_RUN) format --dry-run

mago-fix:
	$(MAGO_RUN) lint --fix
	$(MAGO_RUN) format

mago-baseline:
	$(MAGO_RUN) analyze --baseline mago-baseline.toml --generate-baseline --backup-baseline

test:
	PHP_VERSION=$(PHP_VERSION) $(PHP) $(XDEBUG_OPTIONS) $(PHPUNIT) -c phpunit.xml --no-coverage

test-integration:
	DOCKER_NETWORK=$(PLATFORM_NETWORK) DOCKER_OPTS="$${DOCKER_OPTS:--it} -e ENABLE_INTEGRATION_TEST=1 -e TEST_SCHEMA_REGISTRY_HOST=$(SCHEMA_REGISTRY_IPV4) -e TEST_SCHEMA_REGISTRY_PORT=8081" \
	  PHP_VERSION=$(PHP_VERSION) $(PHP) $(XDEBUG_OPTIONS) $(PHPUNIT) -c phpunit-integration.xml --no-coverage

coverage:
	PHP_VERSION=$(PHP_VERSION) $(PHP) -d xdebug.mode=coverage $(PHPUNIT) -c phpunit.xml
	PHP_VERSION=$(PHP_VERSION) $(PHP) $(XDEBUG_OPTIONS) bin/coverage-check.php build/logs/phpunit/clover.xml $(COVERAGE_MIN)

infection-testing:
	$(MAKE) coverage
	cp -f build/logs/phpunit/junit.xml build/logs/phpunit/phpunit.junit.xml
	PHP_VERSION=$(PHP_VERSION) $(PHP) $(XDEBUG_OPTIONS) $(INFECTION) --coverage=build/logs/phpunit --min-msi=100 --threads=max

install-phars:
	curl https://github.com/FriendsOfPHP/PHP-CS-Fixer/releases/download/v$(PHP_CS_FIXER_VERSION)/php-cs-fixer.phar -o bin/php-cs-fixer.phar -LR -z bin/php-cs-fixer.phar
	chmod a+x bin/php-cs-fixer.phar
	curl https://getcomposer.org/download/$(COMPOSER_VERSION)/composer.phar -o bin/composer.phar -LR -z bin/composer.phar
	chmod a+x bin/composer.phar
	curl https://github.com/carthage-software/mago/releases/download/$(MAGO_VERSION)/mago-$(MAGO_VERSION)-$(MAGO_ARCH)-unknown-linux-musl.tar.gz -fsSL \
	  | tar -xzO mago-$(MAGO_VERSION)-$(MAGO_ARCH)-unknown-linux-musl/mago > $(MAGO)
	chmod a+x $(MAGO)

platform:
	docker compose down
	docker compose up -d
	DOCKER_NETWORK=$(PLATFORM_NETWORK) bin/wait-for-all.sh

platform-logs:
	docker compose logs -f

clean:
	rm -rf vendor build
	docker compose down

help:
	# Usage:
	#   make <target> [OPTION=value]
	#
	# Targets:
	#   docker                  Build the local PHP docker image
	#   install-phars           Download composer, php-cs-fixer and mago binaries into bin/
	#   install-dependencies    Install dependencies
	#   update-dependencies     Run composer update (COMPOSER_STABILITY=--prefer-lowest|--prefer-stable)
	#   code-check              Run mago-check + php-cs-fixer check (for CI)
	#   fix-code-style          Fix code style using php-cs-fixer, then mago lint --fix + format
	#   mago-check              Run mago lint + analyze + format check
	#   mago-lint               Run the mago linter only
	#   mago-format-check       Show the diff the mago formatter would apply
	#   mago-analysis           Run the mago static analyzer only
	#   mago-fix                Apply mago lint fixes and format the code
	#   mago-baseline           Regenerate mago-baseline.toml
	#   test                    Run unit tests (default)
	#   coverage                Run unit tests with code coverage and check the minimum
	#   infection-testing       Run infection/mutation testing
	#   platform                Start the Confluent platform for integration tests
	#   platform-logs           Follow the platform logs
	#   test-integration        Run integration tests against the platform
	#   clean                   Remove build and vendor directories and stop the platform
	#   help                    You're looking at it!
