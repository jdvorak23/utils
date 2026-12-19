<?php

namespace Cesys\Utils\Entities;

use Cesys\Utils\Arrays;
use Nette\Utils\FileSystem;


/**
 * Name conventions stejné jako při použití pathinfo()
 */
class FilePathInfo
{
	/**
	 * @var string
	 */
	private string $dirname;

	/**
	 * @var string|null Případná extension. '' je ve chvíli, kdy soubor má název např "neco.", null má pokud nemá, tj. "neco"
	 */
	private ?string $extension;

	/**
	 * @var string Pouze název souboru, bez případné extension (a bez tečky)
	 */
	private string $filename;


	public array $onChange = [];


	/**
	 * @param string $path
	 * @return static
	 */
	public static function createFromPath(string $path)
	{
		if ($path === '') {
			throw new \InvalidArgumentException('Path must not be empty.');
		}

		$pathInfo = pathinfo($path);
		$entity = new static();
		$entity->setDirname($pathInfo['dirname']);
		$entity->setExtension($pathInfo['extension'] ?? null);
		$entity->setFilename($pathInfo['filename']);
		return $entity;
	}


	/**
	 * @param \SplFileInfo $file
	 * @return static
	 */
	public static function createFromSplFileInfo(\SplFileInfo $file)
	{
		$realPath = $file->getRealPath();
		if ($realPath === false) {
			throw new \InvalidArgumentException("'{$file->getPathname()}' does not exist.");
		}

		return static::createFromPath($realPath);
	}

	public function getDirname(): string
	{
		return $this->dirname;
	}

	public function setDirname(string $dirname): void
	{
		if ($dirname !== '') {
			$this->dirname = $dirname;
			Arrays::invoke($this->onChange, $this);
		}
	}

	public function getBasename(): string
	{
		if ($this->extension !== null) {
			return $this->filename . '.' . $this->extension;
		}
		return $this->filename;
	}

	public function getExtension(): ?string
	{
		return $this->extension;
	}

	public function setExtension(?string $extension): void
	{
		$this->extension = $extension;
		Arrays::invoke($this->onChange, $this);
	}

	public function getFilename(): string
	{
		return $this->filename;
	}

	public function setFilename(string $filename): void
	{
		$this->filename = $filename;
		Arrays::invoke($this->onChange, $this);
	}


	public function getRealPath(): string
	{
		return FileSystem::joinPaths($this->dirname, $this->getBasename());
	}

	public function appendStringToFilename(string $stringToAppend, bool $onlyIfNotContains = true, string $delimiter = '_'): void
	{
		if ($stringToAppend === '') {
			return;
		}
		if ($onlyIfNotContains && str_contains($this->filename, $stringToAppend)) {
			// filename už obsahuje $stringToAppend a nechceme znova přidávat
			return;
		}

		$this->filename .= $delimiter . $stringToAppend;
		Arrays::invoke($this->onChange, $this);
	}

	/**
	 * Najde první volný název souboru
	 * @param string $delimiter
	 * @return bool jestli se název musel změnit
	 */
	public function setFilenameToUnused(string $delimiter = '_'): bool
	{
		if ( ! file_exists($this->getRealPath())) {
			return false;
		}
		$i = 0;
		$originalFilename = $this->filename;
		while(file_exists($this->getRealPath())) {
			$i++;
			$this->filename = $originalFilename . $delimiter . $i;
		}
		Arrays::invoke($this->onChange, $this);
		return true;
	}

}