<?php

namespace MediaWiki\Extension\Produnto\Server;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\RequestOptions;
use InvalidArgumentException;
use MediaWiki\Extension\Produnto\Fetcher\FetchStatus;
use MediaWiki\Extension\Produnto\Store\NameStore;
use MediaWiki\Extension\Produnto\Store\PackageBuilder;
use MediaWiki\Extension\Produnto\Store\PackageMetaAccess;
use MediaWiki\Http\HttpRequestFactory;
use Wikimedia\IPUtils;
use ZipArchive;

/**
 * Client for a single GitLab server
 */
class GitlabServer extends GitServer {
	private readonly string $url;
	private readonly array $projectPrefixes;
	private readonly ?string $proxy;
	private readonly float|int $maxFileSize;
	private ?array $webhookIps = null;

	/**
	 * @param HttpRequestFactory $httpRequestFactory
	 * @param callable $dnsResolver A function with the signature of
	 *   dns_get_record(), used to look up A and AAAA records.
	 * @param array $config Associative array:
	 *   - url: The base URL of the GitLab installation (external_url)
	 *   - projectPrefixes: An array of strings specifying allowable project
	 *     path prefixes, e.g. "repos/scribunto"
	 *   - proxy: The HTTP proxy to use to contact GitLab
	 *   - maxFileSize: The maximum size of each file in a package in bytes
	 *     (default 10 MiB)
	 *   - webhookIps: A string or array of strings giving IP addresses or
	 *     ranges which are allowed to post to the GitLab webhook; the GitLab
	 *     server IP. By default, look up the host part of the URL.
	 */
	public function __construct(
		private readonly HttpRequestFactory $httpRequestFactory,
		private $dnsResolver,
		array $config,
	) {
		$this->url = self::addTrailingSlash( $config['url'] );
		$this->projectPrefixes = $config['projectPrefixes'];
		$this->proxy = $config['proxy'] ?? null;
		$this->maxFileSize = $config['maxFileSize'] ?? 10 * 1024 * 1024;
		if ( isset( $config['webhookIps'] ) ) {
			$this->webhookIps = (array)$config['webhookIps'];
		}
	}

	/**
	 * Add a trailing slash if the string doesn't already have one
	 */
	private function addTrailingSlash( string $s ): string {
		if ( $s === '' ) {
			return '';
		} elseif ( !str_ends_with( $s, '/' ) ) {
			return $s . '/';
		} else {
			return $s;
		}
	}

	/**
	 * Extract the package name from a project URL. This is the last component
	 * of the project path, so projects in subgroups are named without the
	 * subgroup.
	 */
	public function urlToName( string $url ): ?string {
		if ( !str_starts_with( $url, $this->url ) ) {
			return null;
		}
		$project = substr( $url, strlen( $this->url ) );
		foreach ( $this->projectPrefixes as $prefix ) {
			$prefix = self::addTrailingSlash( $prefix );
			if ( str_starts_with( $project, $prefix ) ) {
				$components = explode( '/', substr( $project, strlen( $prefix ) ) );
				$name = end( $components );
				return $name === '' ? null : $name;
			}
		}
		return null;
	}

	public function hasUrl( string $url ): bool {
		return $this->urlToName( $url ) !== null;
	}

	/**
	 * Extract the project path from a project URL
	 */
	private function urlToProjectPath( string $url ): string {
		if ( !str_starts_with( $url, $this->url ) ) {
			throw new InvalidArgumentException( 'URL is not on this server' );
		}
		return substr( $url, strlen( $this->url ) );
	}

	/**
	 * Fetch a package from the server and insert the contents into the database.
	 */
	public function fetch( PackageMetaAccess $package, PackageBuilder $dest ): FetchStatus {
		$status = new FetchStatus;
		$client = $this->createGuzzleClient();
		$file = tmpfile();
		$fileName = stream_get_meta_data( $file )['uri'];
		try {
			$response =
				$client->get(
					$this->url . 'api/v4/projects/' .
					rawurlencode( $this->urlToProjectPath( $package->getFetchedUrl() ) ) .
					'/repository/archive.zip' .
					'?sha=' . rawurlencode( $package->getUpstreamRef() ),
					[ RequestOptions::SINK => $file ]
				);
		} catch ( GuzzleException $e ) {
			$status->guzzleError( $e );
			return $status;
		}
		if ( $response->getStatusCode() !== 200 ) {
			$status->httpError( $response );
			return $status;
		}
		$archive = new ZipArchive;
		$openStatus = $archive->open( $fileName, ZipArchive::RDONLY );
		if ( $openStatus !== true ) {
			$status->genericError( 'Unable to open zip file: ' . $archive->getStatusString() );
			return $status;
		}
		for ( $i = 0; $i < $archive->numFiles; $i++ ) {
			$stat = $archive->statIndex( $i );
			if ( str_ends_with( $stat['name'], '/' ) ) {
				// Ignore directories
				continue;
			}
			$name = $this->stripInitialPathSegment( $stat['name'] );
			if ( $name === null ) {
				// Ignore files not in a directory
				continue;
			}
			if ( strlen( $name ) > NameStore::MAX_LENGTH ) {
				$status->genericError( "The file path \"$name\" is too long" );
				continue;
			}
			if ( $stat['size'] >= $this->maxFileSize ) {
				$status->genericError( "The file \"$name\" is too big" );
				continue;
			}
			$contents = $archive->getFromIndex( $i );
			if ( $contents === false ) {
				$status->genericError( "Error reading zip file entry \"$name\": " .
					$archive->getStatusString() );
				continue;
			}
			$dest->addFile( $name, $contents );
		}
		return $status;
	}

	/**
	 * Get a Guzzle client suitable for fetching from the Gitlab server.
	 */
	private function createGuzzleClient(): Client {
		$opts = [ 'http_errors' => false ];
		if ( $this->proxy !== null ) {
			$opts['proxy'] = $this->proxy;
		}
		return $this->httpRequestFactory->createGuzzleClient( $opts );
	}

	/**
	 * Strip the initial directory from a path
	 */
	private function stripInitialPathSegment( string $name ): ?string {
		$slashPos = strpos( $name, '/' );
		if ( $slashPos === false || $slashPos >= strlen( $name ) - 1 ) {
			return null;
		}
		return substr( $name, $slashPos + 1 );
	}

	/**
	 * Check whether an IP address is allowed to post to the webhook endpoint
	 */
	public function isWebhookIp( string $ip ): bool {
		if ( $this->webhookIps === null ) {
			$host = parse_url( $this->url, PHP_URL_HOST );
			if ( $host === null || $host === '' ) {
				throw new \RuntimeException( 'Invalid configured GitLab URL' );
			}
			$allowedRanges = [];
			foreach ( [ DNS_A => 'ip', DNS_AAAA => 'ipv6' ] as $type => $field ) {
				// phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged
				$records = @( $this->dnsResolver )( $host, $type );
				foreach ( $records ?: [] as $record ) {
					$allowedRanges[] = $record[$field];
				}
			}
			if ( !$allowedRanges ) {
				throw new \RuntimeException( 'Could not resolve host for GitLab URL' );
			}
		} else {
			$allowedRanges = $this->webhookIps;
		}
		foreach ( $allowedRanges as $net ) {
			if ( IPUtils::isInRange( $ip, $net ) ) {
				return true;
			}
		}
		return false;
	}
}
