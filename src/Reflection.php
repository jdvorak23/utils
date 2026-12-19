<?php

namespace Cesys\Utils;

use ReflectionClass;
use ReflectionException;
use ReflectionMethod;
use ReflectionProperty;

/**
 * Helper pro různé Reflection - vše cachuje takže nevytváříme zbytečně znovu
 */
final class Reflection
{
	
	private static array $cache = [];
	
	
	/**
	 * @param string $className
	 * @return ReflectionClass
	 * @throws ReflectionException
	 */
	public static function getReflectionClass(string $className): ReflectionClass
	{
		if (isset(self::$cache[__METHOD__][$className])) {
			return self::$cache[__METHOD__][$className];
		}
		return self::$cache[__METHOD__][$className] = new ReflectionClass($className);
	}
	
	
	/**
	 * Vrací všechny \ReflectionProperty properties definované ve třídě $className
	 * Bez private properties v předcích
	 * @param string $className
	 * @return ReflectionProperty[]
	 * @throws ReflectionException
	 */
	public static function &getReflectionPropertiesOfClass(string $className): array
	{
		if (isset(self::$cache[__METHOD__][$className])) {
			return self::$cache[__METHOD__][$className];
		}
		
		self::$cache[__METHOD__][$className] = self::getReflectionClass($className)->getProperties();
		return self::$cache[__METHOD__][$className];
	}
	
	
	/**
	 * Vrací všechny \ReflectionProperty properties definované ve třídě $className
	 * Bez private properties v předcích
	 * @param string $className
	 * @return ReflectionProperty[] Klíče jsou názvy properties
	 * @throws ReflectionException
	 */
	public static function &getReflectionPropertiesOfClassByName(string $className): array
	{
		if (isset(self::$cache[__METHOD__][$className])) {
			return self::$cache[__METHOD__][$className];
		}
		
		$result = [];
		foreach (self::getReflectionPropertiesOfClass($className) as $property) {
			$result[$property->getName()] = $property;
		}
		
		self::$cache[__METHOD__][$className] = $result;
		return self::$cache[__METHOD__][$className];
	}
	
	
	/**
	 * Vrací všechny \ReflectionProperty properties definované ve třídě $className
	 * I s private properties v předcích
	 * @param string $className
	 * @return ReflectionProperty[]
	 * @throws ReflectionException
	 */
	public static function &getAllReflectionPropertiesOfClass(string $className): array
	{
		if (isset(self::$cache[__METHOD__][$className])) {
			return self::$cache[__METHOD__][$className];
		}
		
		$properties = [];
		$rc = self::getReflectionClass($className);
		do {
			// Změna pořadí -> přednost má ten dřívější
			$properties = array_merge($rc->getProperties(), $properties);
		} while ($rc = $rc->getParentClass());
		
		self::$cache[__METHOD__][$className] = $properties;
		return self::$cache[__METHOD__][$className];
	}
	
	
	/**
	 * @param string $className
	 * @return ReflectionMethod[]
	 * @throws ReflectionException
	 */
	public static function &getReflectionMethodsOfClass(string $className): array
	{
		if (isset(self::$cache[__METHOD__][$className])) {
			return self::$cache[__METHOD__][$className];
		}
		
		self::$cache[__METHOD__][$className] = self::getReflectionClass($className)->getMethods();
		return self::$cache[__METHOD__][$className];
	}
	
	
	/**
	 * Klíče jsou názvy metod
	 * @param string $className
	 * @return ReflectionMethod[]
	 * @throws ReflectionException
	 */
	public static function &getReflectionMethodsByNameOfClass(string $className): array
	{
		if (isset(self::$cache[__METHOD__][$className])) {
			return self::$cache[__METHOD__][$className];
		}
		
		$result = [];
		foreach (self::getReflectionMethodsOfClass($className) as $method) {
			$result[$method->getName()] = $method;
		}
		self::$cache[__METHOD__][$className] = $result;
		return self::$cache[__METHOD__][$className];
	}
	
	
	/**
	 * @param string $className
	 * @return array
	 * @throws ReflectionException
	 */
	public static function &getUsedTraits(string $className): array
	{
		if (isset(self::$cache[__METHOD__][$className])) {
			return self::$cache[__METHOD__][$className];
		}
		
		self::getReflectionClass($className);
		$results = [];
		foreach (array_reverse(class_parents($className)) + [$className => $className] as $class) {
			$results += self::traitUsesRecursive($class);
		}
		
		self::$cache[__METHOD__][$className] = array_values(array_unique($results));
		return self::$cache[__METHOD__][$className];
	}
	
	
	private static function traitUsesRecursive(string $className): array
	{
		$traits = class_uses($className);
		foreach ($traits as $className) {
			$traits += self::traitUsesRecursive($className);
		}
		
		return $traits;
	}
	
	
	/**
	 * Vrací 'magic' properties (podobně jako a zkopírováno z Nette/SmartObject) z anotací nad třídou
	 * a z anotací předků / trait
	 * $type je část za "@property". tj. "" pro "@property", "-read" pro "@property-read" atd.
	 * @param string $className
	 * @return array of [$type, $propertyType, $propertyName]
	 * @throws ReflectionException
	 */
	public static function getMagicProperties(string $className): array
	{
		static $cache;
		$matches = &$cache[$className];
		if ($matches !== null) {
			return $matches;
		}
		$matches = [];
		$reflectionClass = self::getReflectionClass($className);
		preg_match_all(
			'~^  [ \t*]*  @property(|-read|-write|-deprecated)  [ \t]+  ([?\w|]+)  [ \t]+  \$  (\w+)  ()~mx',
			(string)$reflectionClass->getDocComment(),
			$matches,
			PREG_SET_ORDER,
		);
		
		foreach ($matches as &$match) {
			$match = array_slice($match, 1, 3);
		}
		
		foreach ($reflectionClass->getTraits() as $trait) {
			$matches = array_merge(self::getMagicProperties($trait->name), $matches);
		}
		
		if ($parent = get_parent_class($className)) {
			$matches = array_merge(self::getMagicProperties($parent), $matches);
		}
		return $matches;
	}
	
	
	/**
	 * @param ReflectionProperty $ref
	 * @param string $name
	 * @return string|null
	 */
	public static function parseAnnotation(ReflectionProperty $ref, string $name): ?string
	{
		$re = '#[\s*]@' . preg_quote($name, '#') . '(?=\s|$)[ \t]+(.+)?#';
		if ($ref->getDocComment() && preg_match($re, trim($ref->getDocComment(), '/*'), $m)) {
			return $m[1] ?? '';
		}
		
		return null;
	}
	
	
	public static function expandClassName(string $name, ReflectionClass $context): string
	{
		return \Nette\Utils\Reflection::expandClassName($name, $context);
	}
}