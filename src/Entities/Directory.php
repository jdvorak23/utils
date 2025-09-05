<?php

namespace Cesys\Utils\Entities;

use Nette\Utils\Finder;

class Directory extends FileSystemEntity
{
	/**
	 * @param \SplFileInfo $splFileInfo
	 * @return static
	 * @throws \InvalidArgumentException
	 */
	public static function createFromSplFileInfo(\SplFileInfo $splFileInfo)
	{
		if ($splFileInfo->getRealPath() === false) {
			throw new \InvalidArgumentException("'{$splFileInfo->getPathname()}' does not exists.");
		}
		if ( ! $splFileInfo->isDir()) {
			throw new \InvalidArgumentException("'{$splFileInfo->getRealPath()}' is not a directory.");
		}
		$directory = new static();
		$directory->splFileInfo = $splFileInfo;
		return $directory;
	}


	/**
	 * @return static[]
	 */
	public function getSubDirectories(): array
	{
		$directories = [];
		foreach (Finder::findDirectories('*')->in($this->splFileInfo->getRealPath()) as $folder) {
			$directory = static::createFromSplFileInfo($folder);
			$directories[] = $directory;
		}

		usort($directories, fn(Directory $a, Directory $b) => $a->getSplFileInfo()->getRealPath() <=> $b->getSplFileInfo()->getRealPath());
		return $directories;
	}


	/**
	 * @return File[]
	 */
	public function getFiles(): array
	{
		$files = [];
		foreach (Finder::findFiles('*')->in($this->splFileInfo->getRealPath()) as $file) {
			$files[] = File::createFromSplFileInfo($file);
		}

		usort($files, fn(File $a, File $b) => $a->getSplFileInfo()->getRealPath() <=> $b->getSplFileInfo()->getRealPath());
		return $files;
	}


	public function getTotalFilesCount(): int
	{
		$finder = Finder::findFiles('*')->from($this->splFileInfo->getRealPath());
		return iterator_count($finder);
	}

}