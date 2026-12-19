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
	public static function createFromSplFileInfo(\SplFileInfo $splFileInfo): static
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
		$finder = Finder::findDirectories('*')
			->in($this->splFileInfo->getRealPath())
			->sortBy(static fn(\SplFileInfo $a, \SplFileInfo $b): int => $a->getRealPath() <=> $b->getRealPath());
		
		$directories = [];
		foreach ($finder as $folder) {
			$directories[] = static::createFromSplFileInfo($folder);
		}
		
		return $directories;
	}
	
	
	/**
	 * @return File[]
	 */
	public function getFiles(): array
	{
		$finder = Finder::findFiles('*')
			->in($this->splFileInfo->getRealPath())
			->sortBy(static fn(\SplFileInfo $a, \SplFileInfo $b): int => $a->getRealPath() <=> $b->getRealPath());
		
		$files = [];
		foreach ($finder as $file) {
			$files[] = File::createFromSplFileInfo($file);
		}
		
		return $files;
	}
	
	
	public function getTotalFilesCount(): int
	{
		$finder = Finder::findFiles('*')->from($this->splFileInfo->getRealPath());
		return iterator_count($finder);
	}
	
}