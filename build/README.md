# Release Builder for Sellacious

### Requirements for this script

1. All extension's manifests should be up to date except for the version number, Copyright year and release date.
1. All files must be encoded as UTF8 without BOM
1. All files must strictly use `CR` (Unix Line Endings). Do not use `LF` (Mac) or `CRLF` (Windows).
1. Non core extensions should not be present in this repo during the build process, otherwise they would be included if matched.
1. All the SQL files for all included components, `joomla.sql` and `sample_*.sql` files in `/installation` folder are up to date.


#### Running this script

1. Open a terminal window for command line access to PHP Cli Script.
1. Change working directory to root directory of the sellacious repository. E.g. - `cd <path-to-repository>`
1. Checkout the desired branch in git. E.g. - `git checkout <branch name>`
1. Execute this script as: `php ./build/build.php -v <version-number> -q <quiet-mode-option>`
1. If everything goes fine, the release packages will be found in the folder: `/build/tmp/<version-number>`
1. The spaces after `-v` or `-q` are optional. That means `-v1.6.0` is equivalent to `-v 1.6.0`

#### Example

```sh
cd /home/izhar/git/sellacious
git checkout staging
php ./build/build.php -v 1.6.0-beta1-dev
```

or

```sh
cd /home/izhar/git/sellacious
git checkout staging
php ./build/build.php -v 1.6.0-beta1-dev -q2
```



## Note

Version number has three parts each separated by a `-` (dash).  
* **First** part is the semantic version number in the format `<major>.<minor>.<patch>` like `1.6.0`  
* **Second** part is the release status - such as `dev`, `alpha1`, `beta1`, `rc1`, `stable`  
* **Third** part is optional and can only be `dev` which indicates that the release is still in development phase of the specified release.


The Quiet mode option accepts one of three values, viz, 0 or 1 or 2.


- `php ./build/build.php -v1.6.0 -q0`:  

    This will ASK you the Version and Date for each extension, and set them accordingly in all files for that extension.
    - When prompted for **version** you can enter a new version value, and when prompted for **date** you can enter a new date in **YYYY-MM-DD** format. 
    - If for any specific extension you want to use the default values (see `-q2` below) just press enter when prompted for version or date.
    - If for any specific extension you want to skip changing the version and date tags (see `-q1` below) just type a dot "." and press enter when prompted for version or date.

- `php ./build/build.php -v1.6.0 -q1`:  

    This will NOT modify any version tag or release date values for any file.

- `php ./build/build.php -v1.6.0 -q2`:  

    This will set the version tag to **1.6.0** and release date value to **current date** in all files without prompting for each extension.

