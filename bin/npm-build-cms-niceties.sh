#!/bin/bash
vendor/bin/webpack install vendor/sunnysideup/cms-niceties/client
vendor/bin/webpack build vendor/sunnysideup/cms-niceties/client
vendor/bin/sake tasks:sri
composer vendor-expose
