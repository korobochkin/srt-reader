SHELL := /bin/sh

ifeq ($(GITHUB_ACTIONS),true)
	PHP_CS_FIXER_SHOW_PROGRESS := none
else
	PHP_CS_FIXER_SHOW_PROGRESS := bar
endif

build:
	docker compose --file development/docker-compose.yml build --pull

bake-tests:
	docker buildx bake --file=development/docker-compose-tests.yml

bake-tests-print:
	docker buildx bake --file=development/docker-compose-tests.yml --print

up:
	docker compose \
		--file=development/docker-compose.yml \
		up \
		--detach \
		--no-build \
		--quiet-pull \
		--remove-orphans \
		--timeout=120 \
		--wait \
		--yes

_up-%:
	docker compose \
		--file=development/docker-compose-tests.yml \
		up \
		--no-build \
		--quiet-pull \
		--remove-orphans \
		--timeout=120 \
		--wait-timeout=120 \
		--yes \
		--abort-on-container-failure \
		--no-log-prefix \
		--exit-code-from=$* \
		--attach=$* \
		$*

up-php-syntax-php-8.4: _up-php-syntax-php-8.4

up-php-syntax-php-8.5: _up-php-syntax-php-8.5

up-php-syntax-php-8.6: _up-php-syntax-php-8.6

up-tests-integration: _up-tests-runner-integration

up-tests-unit: _up-tests-runner-unit

up-psalm: _up-psalm

up-php-cs-fixer: _up-php-cs-fixer

stop:
	docker compose --file=development/docker-compose.yml stop

down:
	docker compose --file=development/docker-compose.yml down --remove-orphans --volumes

down-tests:
	docker compose --file=development/docker-compose-tests.yml down --remove-orphans --volumes

code:
	./vendor/bin/php-cs-fixer \
		fix \
		--config="development/php-cs-fixer/php-cs-fixer.dist.php" \
		--cache-file="development/php-cs-fixer/php-cs-fixer.cache" \
		--format=txt \
		--no-interaction

php-cs-fixer-check:
	./vendor/bin/php-cs-fixer \
		check \
		--config="development/php-cs-fixer/php-cs-fixer.dist.php" \
		--cache-file="development/php-cs-fixer/php-cs-fixer.cache" \
		--format=@auto \
		--no-interaction \
		--show-progress=$(PHP_CS_FIXER_SHOW_PROGRESS)

php-syntax:
	find . -type f -name "*.php" \( -path "./source/*" -o -path "./grammar/*" \) -print0 \
	| xargs --null --verbose --max-procs=4 --max-args=1 php --syntax-check

php-syntax-busybox:
	find . -type f -name "*.php" \( -path "./source/*" -o -path "./grammar/*" \) -print0 \
	| xargs -0 -t -P 4 -n 1 php --syntax-check

psalm:
	./vendor/bin/psalm --config="development/psalm/psalm.xml"

psalm-alter:
	./vendor/bin/psalm --config="development/psalm/psalm.xml" --alter --issues=all

vendor: composer.json composer.lock
	composer install --no-scripts --no-interaction --no-progress --classmap-authoritative

grammar/SrtParser.php: grammar/srt.pp3 vendor
	php ./development/grammar-generator/grammar-generator.php

grammar: grammar/SrtParser.php code

tests-unit:
	./vendor/bin/phpunit --no-progress --config=tests/unit/phpunit.xml --testsuite=unit

tests-integration:
	./vendor/bin/phpunit --no-progress --config=tests/integration/phpunit.xml --testsuite=integration

strace-base-example:
	strace \
		--follow-forks \
		--output=tmp/strace-base-example.log \
		--string-limit=1024 \
		--absolute-timestamps \
		--syscall-times \
		php development/examples/base-example.php

strace-%-base-example:
	strace \
		--follow-forks \
		--output=tmp/strace-$*-base-example.log \
		--string-limit=1024 \
		--absolute-timestamps \
		--syscall-times \
		--trace=$* \
		php development/examples/base-example.php

git-diff:
	mkdir -p tmp
	rm -f tmp/diff.txt
	git diff main --no-color -U10 --raw --output=tmp/diff.txt

set-permissions:
	# Use the same UID, GID as in the development/docker-compose.yml
	bash development/shells/set-permissions.sh 1001 1001

.PHONY: \
	build \
	bake-tests \
	bake-tests-print \
	up \
	_up-% \
	up-php-syntax-php-8.4 \
	up-php-syntax-php-8.5 \
	up-php-syntax-php-8.6 \
	up-tests-integration \
	up-tests-unit \
	up-psalm \
	up-php-cs-fixer \
	stop \
	down \
	down-tests \
	code \
	php-cs-fixer-check \
	php-syntax \
	php-syntax-busybox \
	psalm \
	psalm-alter \
	grammar/srt.php \
	grammar \
	tests-unit \
	tests-integration \
	strace-base-example \
	strace-%-base-example \
	git-diff \
	set-permissions
