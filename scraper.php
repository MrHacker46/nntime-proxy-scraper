<?php
/**
 * ProxyScrape Proxy Scraper
 * 
 * Scrapes proxy information from proxyscrape.com (United States proxies)
 * 
 * @author Weidi Zhang
 * @license GPL v3
 */

declare(strict_types=1);

class ProxyScraper
{
    private int $maxPages;
    private array $proxies = [];
    private int $curlTimeout;

    private const BASE_URL = 'https://raw.githubusercontent.com/ShiftyTR/Proxy-List/master/http.txt';
    private const PROXY_PATTERN = '/^\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3}:\d+$/m';

    public function __construct(int $maxPages = 1, int $curlTimeout = 15)
    {
        $this->maxPages = max($maxPages, 1);
        $this->curlTimeout = $curlTimeout;
    }

    public function scrape(): void
    {
        $this->log('ProxyScrape Proxy Scraper by Weidi Zhang (github.com/ebildude123)');
        $this->log(sprintf('Starting scraper with setting to fetch %d batch(es)', $this->maxPages));

        for ($page = 1; $page <= $this->maxPages; $page++) {
            $this->scrapePage($page);
        }

        $this->saveProxies();
    }

    private function scrapePage(int $page): void
    {
        $this->log(sprintf('Starting to scrape proxies on batch: %d', $page));

        $url = self::BASE_URL;
        $data = $this->fetchUrl($url);

        if (!empty($data)) {
            $proxies = $this->extractProxies($data);
            $this->proxies = array_merge($this->proxies, $proxies);
        }

        $this->log(sprintf('Finished scraping proxies on batch: %d', $page));
        $this->log(sprintf('Current total proxy count: %d', count($this->proxies)));
    }

    private function fetchUrl(string $url): string
    {
        $ch = curl_init();
        
        try {
            curl_setopt_array($ch, [
                CURLOPT_URL => $url,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => $this->curlTimeout,
                CURLOPT_SSL_VERIFYPEER => true,
            ]);

            $data = curl_exec($ch);
            
            if (curl_errno($ch)) {
                $this->log('cURL error: ' . curl_error($ch));
                return '';
            }

            return $data !== false ? $data : '';
        } finally {
            curl_close($ch);
        }
    }

    private function extractProxies(string $data): array
    {
        $proxies = [];

        preg_match_all(self::PROXY_PATTERN, $data, $matches);
        
        foreach ($matches[0] as $proxy) {
            $proxies[] = trim($proxy);
        }

        return $proxies;
    }

    private function saveProxies(): void
    {
        $filename = sprintf('%d_proxies.txt', time());
        file_put_contents($filename, implode("\n", $this->proxies));
        $this->log(sprintf('Proxies saved to: %s', $filename));
    }

    private function log(string $message): void
    {
        printf("[%s] %s\n", date('m/d/Y h:i:s A'), $message);
    }

    public function getProxyCount(): int
    {
        return count($this->proxies);
    }

    public function getProxies(): array
    {
        return $this->proxies;
    }
}

// Main execution
$scraper = new ProxyScraper(1);
$scraper->scrape();