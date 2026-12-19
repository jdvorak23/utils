<?php

namespace Cesys\Utils\Entities;

class File extends FileSystemEntity
{
	/**
	 * @param \SplFileInfo $splFileInfo
	 * @return static
	 */
	public static function createFromSplFileInfo(\SplFileInfo $splFileInfo): static
	{
		if ($splFileInfo->getRealPath() === false) {
			throw new \InvalidArgumentException("'{$splFileInfo->getPathname()}' does not exists.");
		}
		if ( ! $splFileInfo->isFile()) {
			throw new \InvalidArgumentException("'{$splFileInfo->getRealPath()}' is not a file.");
		}
		$file = new static();
		$file->splFileInfo = $splFileInfo;
		return $file;
	}
}