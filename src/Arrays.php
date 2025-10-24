<?php

namespace Cesys\Utils;

class Arrays extends \Nette\Utils\Arrays
{
	private static int $generateCodeLevel = 0;

	/**
	 * V poli musí být jen skalární typy a pole, jinak InvalidArgumentException
	 * Pokud je klíč číslo, ve výsledném poli klíč není (počítá automatikcy s tím, že indexy od 0)
	 * @param array $array
	 * @param string $delimiter
	 * @return string
	 */
	public static function generateCode(array $array, string $delimiter = "\t")
	{
		$result = '[';
		self::$generateCodeLevel++;
		foreach ($array as $key => $value) {
			$type = gettype($value);
			if ($type === 'array') {
				$printValue = self::generateCode($value, $delimiter);
			} elseif ($type === 'string') {
				$printValue = "'$value',";
			} elseif ($type === 'integer' || $type === 'double') {
				$printValue = $value . ',';
			} elseif ($type === 'boolean') {
				$printValue = $value ? 'true,' : 'false,';
			} elseif ($type === 'NULL') {
				$printValue = "null,";
			} else {
				throw new \InvalidArgumentException("Array contains unsupported type '$type'");
			}

			if (is_int($key)) {
				$result .= "\n" . str_repeat($delimiter, self::$generateCodeLevel) . "$printValue";
			} else {
				$result .= "\n" . str_repeat($delimiter, self::$generateCodeLevel) . "'$key' => $printValue";
			}
		}
		self::$generateCodeLevel--;
		$result .= $array ? ("\n" . str_repeat($delimiter, self::$generateCodeLevel)) : '';
		$result .= "]" . (self::$generateCodeLevel ? ',' : ';');

		return $result;
	}


	/**
	 * Otrimuje všechny řetězce v deep poli rekursivně
	 * @param array $array
	 * @param bool $trimKeys Otrimuje i string klíče
	 * @return array
	 */
	public static function trimStrings(array $array, bool $trimKeys = false): array
	{
		$result = [];
		foreach ($array as $key => $value) {
			if ($trimKeys && is_string($key)) {
				$key = trim($key);
			}
			if (is_array($value)) {
				$result[$key] = static::trimStrings($value);
			} elseif (is_string($value)) {
				$result[$key] = trim($value);
			} else {
				$result[$key] = $value;
			}
		}
		return $result;
	}
}