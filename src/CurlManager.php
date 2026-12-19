<?php

namespace Cesys\Utils;

class CurlManager
{
	public bool $debug = false;
	
	private array $lastResult;
	
	/**
	 * Sem se ukládají curl_setopt, které pak pro každý dotaz budou přidány
	 * @var array
	 */
	private array $options = [];
	
	/**
	 * Sem se ukládají CURLOPT_HTTPHEADER, které se při dotazu přidají
	 * @var array
	 */
	private array $headers = [];
	
	private $curl;
	
	
	/**
	 * @param string $url
	 * @return string|false
	 */
	public function sendGet(string $url)
	{
		unset($this->lastResult);
		$this->curl = curl_init();
		// Základní options
		curl_setopt($this->curl, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($this->curl, CURLOPT_URL, $url);
		
		return $this->send();
	}
	
	
	/**
	 * @param string $url
	 * @param mixed $fields
	 * @return string|false
	 */
	public function sendPost(string $url, $fields)
	{
		unset($this->lastResult);
		$this->curl = curl_init();
		// Základní options
		curl_setopt($this->curl, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($this->curl, CURLOPT_URL, $url);
		curl_setopt($this->curl, CURLOPT_POST, true);
		curl_setopt($this->curl, CURLOPT_POSTFIELDS, $fields);
		
		return $this->send();
	}
	
	
	public function sendPut(string $url, $data)
	{
		unset($this->lastResult);
		$this->curl = curl_init();
		// Základní options
		curl_setopt($this->curl, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($this->curl, CURLOPT_URL, $url);
		curl_setopt($this->curl, CURLOPT_CUSTOMREQUEST, 'PUT');
		curl_setopt($this->curl, CURLOPT_POSTFIELDS, $data);
		
		return $this->send();
	}
	
	
	public function sendDelete(string $url)
	{
		unset($this->lastResult);
		$this->curl = curl_init();
		// Základní options
		curl_setopt($this->curl, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($this->curl, CURLOPT_URL, $url);
		curl_setopt($this->curl, CURLOPT_CUSTOMREQUEST, 'DELETE');
		
		return $this->send();
	}
	
	
	/**
	 * @return string|false
	 */
	private function send()
	{
		// Nastavené options
		foreach ($this->options as $option => $value) {
			curl_setopt($this->curl, $option, $value);
		}
		// Nastavené headers
		if ($headers = $this->getHeaders()) {
			curl_setopt($this->curl, CURLOPT_HTTPHEADER, $headers);
		}
		// Pokud je debug, nastavíme, že ho chceme
		if ($this->debug) {
			curl_setopt($this->curl, CURLINFO_HEADER_OUT, true);
		}
		
		$response = curl_exec($this->curl);
		curl_close($this->curl);
		
		// Pokud je debug, uložíme
		if ($this->debug) {
			$this->lastResult = curl_getinfo($this->curl);
		}
		
		return $response;
	}
	
	
	/**
	 * @param int $option Jedna z CURLOPT_ konstant
	 * @param mixed $value Různé dle konstanty
	 * @return $this
	 */
	public function addOption(int $option, $value): self
	{
		$this->options[$option] = $value;
		return $this;
	}
	
	
	public function resetOptions(): self
	{
		$this->options = [];
		return $this;
	}
	
	
	public function addHeader(string $name, string $value): self
	{
		$this->headers[$name] = $value;
		return $this;
	}
	
	
	public function resetHeaders(): self
	{
		$this->headers = [];
		return $this;
	}
	
	
	private function getHeaders(): array
	{
		$headers = [];
		foreach ($this->headers as $name => $value) {
			$headers[] = "$name: $value";
		}
		return $headers;
	}
	
	
	public function reset(): self
	{
		$this->resetOptions();
		$this->resetHeaders();
		return $this;
	}
	
	
	public function getLastResult(): ?array
	{
		return $this->lastResult ?? null;
	}
	
	
	public function setBrowserHeaders(): void
	{
		$this->addOption(CURLOPT_HTTPHEADER, [
			'User-Agent: Mozilla/5.0 (X11; Linux x86_64; rv:120.0) Gecko/20100101 Firefox/120.0',
			'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8',
			'Accept-Language: en-US,en;q=0.5',
			'Connection: keep-alive',
		]);
	}
}