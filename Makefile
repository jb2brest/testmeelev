.PHONY: install seed serve test test-defauts test-tout clean

install:
	php composer.phar install

seed:
	php bin/seed.php

serve:
	php -S 127.0.0.1:8000 -t public public/index.php

test:
	php vendor/bin/phpunit --testsuite saine

test-defauts:
	php vendor/bin/phpunit --testsuite defauts

test-tout:
	php vendor/bin/phpunit

clean:
	rm -rf .phpunit.cache data/db.json data/db.json.lock
