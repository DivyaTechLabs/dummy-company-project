# General Instructions

* This GIST only applies for the extensions which are either a part of Sellacious Application or related to it.
* Always add meaningful documentation to each variable, class, methods, functions etc.
* The normal development commits should NOT update version number of the extensions.
* Any new function, class, methods, variables should include `@since   __DEPLOY_VERSION__` in the doc block.
* Any new file should have `@version   __DEPLOY_VERSION__` in the file doc header.
* Ask any development related help on our dedicated StackOverflow portal: https://stackoverflow.com/c/sellacious

---

* You must **always use Fork** of the original repository and commit to your Fork only and then send a [Pull Request](https://help.github.com/desktop/guides/contributing/sending-a-pull-request) targeting the [staging](https://github.com/codeacioustech/sellacious/tree/staging) branch.


# Automatically detect any codestyle issue with your PR

You need to follow all the coding standards and guidelines [here](https://developer.joomla.org/coding-standards/basic-guidelines.html)

To automatically detect and fix any codestyle issue with your PR even before creating a PR or pushing new commits to an existing PR.  

### Setup the PHPCS on your localhost as below (One time setup):

- If you are using PHPStorm as your IDE then you can install composer as: `Tools`  > `Composer` > `Init Composer` 
- Otherwise, you can install composer from [here](https://getcomposer.org)
- Run `composer install` command to install composer dependencies



### Run PHPCS before pushing commits to your PR

- Open `terminal` at the repository root folder
- Run command `sh ./phpcs.sh`
- This will show you any errors in the files on your PR branch
