<?php

namespace MediaWiki\Extension\Produnto\Tests\Integration;

use Wikimedia\Rdbms\IConnectionProvider;
use Wikimedia\Rdbms\IDatabase;
use Wikimedia\Rdbms\IReadableDatabase;

class ValidateDomainDbProvider implements IConnectionProvider {
	public function __construct(
		private ?IConnectionProvider $provider,
		private string $expectedDomain = 'virtual-produnto',
	) {
	}

	/**
	 * @param string|false $domain
	 */
	private function validateDomain( $domain ) {
		if ( $domain !== $this->expectedDomain ) {
			throw new \InvalidArgumentException( "Domain is not {$this->expectedDomain}" );
		}
	}

	/** @inheritDoc */
	public function getPrimaryDatabase( $domain = false ): IDatabase {
		$this->validateDomain( $domain );
		return $this->provider->getPrimaryDatabase( $domain );
	}

	/** @inheritDoc */
	public function getReplicaDatabase( string|false $domain = false, $group = null
	): IReadableDatabase {
		$this->validateDomain( $domain );
		return $this->provider->getReplicaDatabase( $domain, $group );
	}

	/** @inheritDoc */
	public function commitAndWaitForReplication( $fname, $ticket, array $opts = [] ) {
		return $this->provider->commitAndWaitForReplication( $fname, $ticket, $opts );
	}

	/** @inheritDoc */
	public function getEmptyTransactionTicket( $fname ) {
		return $this->provider->getEmptyTransactionTicket( $fname );
	}
}
