<pre><?php

$base     = __DIR__ . '/sellacious/components/com_sellacious';
$langPath = $base . '/language.ini';
$views    = new DirectoryIterator($base . '/layouts/views');
$option   = basename($base);

foreach ($views as $view)
{
	if ($view->isDir() && !$view->isDot())
	{
		$viewName = $view->getBasename();

		echo $viewName;
		echo PHP_EOL;

		$layouts = new DirectoryIterator($view->getPathname());

		foreach ($layouts as $layout)
		{
			if ($layout->isFile() && $layout->getExtension() == 'php' && strpos($layout->getBasename(), '_') === false)
			{
				echo "\t";
				echo $layoutName = $layout->getBasename('.' . $layout->getExtension());
				echo PHP_EOL;

				$upperOption = strtoupper($option);
				$upperView   = strtoupper($viewName);
				$upperLayout = strtoupper($layoutName);

				$path    = $base . '/views/' . $viewName . '/tmpl/' .  $layoutName . '.xml';
				$content = <<<XML
<?xml version="1.0" encoding="utf-8"?>
<metadata>
	<layout title="{$upperOption}_{$upperView}_VIEW_{$upperLayout}_TITLE">
		<message>
			<![CDATA[{$upperOption}_{$upperView}_VIEW_{$upperLayout}_DESC]]>
		</message>
	</layout>
	<fieldset name="request">
		<fields name="request">

		</fields>
	</fieldset>
</metadata>

XML;
				if (!file_exists(dirname($path)))
				{
					mkdir(dirname($path));
				}

				file_put_contents($path, $content);
				file_put_contents($langPath, "{$upperOption}_{$upperView}_VIEW_{$upperLayout}_TITLE=\"\"\n", FILE_APPEND);
				file_put_contents($langPath, "{$upperOption}_{$upperView}_VIEW_{$upperLayout}_DESC=\"\"\n", FILE_APPEND);
			}
		}
	}
}


