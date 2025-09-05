<?php

namespace Cesys\Utils\Entities;

use Cesys\Utils\FileSystemHelper;
use Nette\Utils\FileSystem;

abstract class FileSystemEntity
{
	protected \SplFileInfo $splFileInfo;

	/**
	 * @var string cesta, od které se odvíjí relativní cesta
	 */
	protected string $basePath;

	/**
	 * @var string Základní cesta, od které se odvíjí relativní cesta
	 */
	protected static string $defaultBasePath;

	/**
	 * @param \SplFileInfo $splFileInfo
	 * @return static
	 */
	public abstract static function createFromSplFileInfo(\SplFileInfo $splFileInfo);


	/**
	 * @param string ...$paths
	 * @return static
	 * @throws \InvalidArgumentException
	 */
	public static function createFromPaths(string ...$paths)
	{
		$path = FileSystem::joinPaths(... $paths);
		$splFileInfo = new \SplFileInfo($path);
		return static::createFromSplFileInfo($splFileInfo);
	}


	/**
	 * Nastaví defaultní cestu (od které se odvíjí relativní) pro všechny
	 * @param string $basePath
	 * @return void
	 */
	public static function setDefaultBasePath(string $basePath): void
	{
		$basePath = FileSystem::normalizePath($basePath);
		if ( ! is_dir($basePath)) {
			throw new \InvalidArgumentException("Directory '$basePath' does not exist.");
		}
		static::$defaultBasePath = $basePath;
	}


	public static function getDefaultBasePath(): ?string
	{
		return static::$defaultBasePath ?? null;
	}


	public function getSplFileInfo(): \SplFileInfo
	{
		return $this->splFileInfo;
	}


	/**
	 * @return Directory
	 */
	public function getParentDirectory(): Directory
	{
		$realPath = $this->splFileInfo->getRealPath();
		if ($realPath === DIRECTORY_SEPARATOR) {
			throw new \InvalidArgumentException("Parent directory of directory '/' does not exists.");
		}
		$pattern = '/[^' . preg_quote(DIRECTORY_SEPARATOR, '/') .']*$/';
		return Directory::createFromPaths(preg_replace($pattern, '', $realPath));
	}


	public function getBasePath(): ?string
	{
		return $this->basePath ?? null;
	}


	/**
	 * Nastaví defaultní cestu (od které se odvíjí relativní) pro tuto entitu
	 * @return string|null
	 */
	public function setBasePath(string $basePath): void
	{
		$basePath = FileSystem::normalizePath($basePath);
		if ( ! is_dir($basePath)) {
			throw new \InvalidArgumentException("Directory '$basePath' does not exist.");
		}
		$this->basePath = $basePath;
	}


	/**
	 * Vrátí relativní cestu - vzhledem k argumentu $basePath, pokud byl zadán, jinak vzhledem k nastavenému $this->basePath,
	 * nebo pokud není nastaven tak ke static::$defaultBasePath společnému pro všechny entity
	 * Pokud není nastaveno ani jedno z výše uvedeného, výjimka
	 * @param string|null $basePath
	 * @return string
	 */
	public function getRelativePath(?string $basePath = null): string
	{
		if ($basePath !== null) {
			$usedBasePath = $basePath;
		} elseif (isset($this->basePath)) {
			$usedBasePath = $this->basePath;
		} elseif (isset(static::$defaultBasePath)) {
			$usedBasePath = static::$defaultBasePath;
		} else {
			throw new \LogicException('$basePath, nor static::$basePath, nor static::$defaultBasePath are set.');
		}

		return FileSystemHelper::getRelativePath($usedBasePath, $this->splFileInfo->getRealPath());
	}


}