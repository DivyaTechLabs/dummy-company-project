changed_files=$(git diff ..staging --name-only | grep ".php$")
if [ ! -z "$changed_files" ];
then
  vendor/bin/phpcs --standard="ruleset.xml" $changed_files
else
  echo "No file changes are available for code styles."
fi
