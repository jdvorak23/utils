<?php

namespace Cesys\Utils;

use Nette\Utils\FileSystem;

class FileSystemHelper
{
	/**
	 * Vrátí relativní cestu cesty $path vzhledem k $baseDir (z $path odebere počáteční $baseDir)
	 * @param string $baseDir
	 * @param string $path
	 * @return string
	 * @throws \InvalidArgumentException pokud $path není v cestě $baseDir
	 */
	public static function getRelativePath(string $baseDir, string $path): string
	{
		// Ujistíme se, že $baseDir bude mít na konci '/'
		$baseDir = trim($baseDir, DIRECTORY_SEPARATOR);
		$baseDir = DIRECTORY_SEPARATOR . $baseDir . DIRECTORY_SEPARATOR;
		$baseDir = FileSystem::normalizePath($baseDir);

		$normalizedPath = ltrim($path, DIRECTORY_SEPARATOR);
		$normalizedPath = DIRECTORY_SEPARATOR . $normalizedPath;
		$normalizedPath = FileSystem::normalizePath($normalizedPath);

		if ($baseDir === ($normalizedPath . DIRECTORY_SEPARATOR)) {
			return '';
		}

		if ( ! str_starts_with($normalizedPath, $baseDir)) {
			throw new \InvalidArgumentException("'{$baseDir}' is not in path of base directory '$normalizedPath'.");
		}

		return Strings::substring($normalizedPath, Strings::length($baseDir));
	}
}