<?php

namespace MediaWiki\Extension\Produnto\Rest;

use MediaWiki\Extension\Produnto\Store\ProduntoStore;
use MediaWiki\Permissions\PermissionManager;
use MediaWiki\Rest\Handler;
use MediaWiki\Revision\RevisionRecord;
use Wikimedia\Rdbms\IConnectionProvider;
use Wikimedia\Timestamp\TimestampFormat;

class RecentDeploymentsHandler extends Handler {
	private int|null|false $activeId = false;

	public function __construct(
		private readonly ProduntoStore $store,
		private readonly PermissionManager $permissionManager,
		private readonly IConnectionProvider $dbProvider
	) {
	}

	/** @inheritDoc */
	protected function getETag() {
		return '"' . ( $this->getActiveId() ?? 'null' ) . '"';
	}

	/** @inheritDoc */
	public function execute() {
		$deployments = $this->store->getRecentDeployments();

		$revIdsByWiki = [];
		$infosByWiki = [];
		foreach ( $deployments as $deployment ) {
			$id = $deployment->getId();
			$wiki = $deployment->getControlWikiId();
			$rev = $deployment->getControlRevisionId();

			$packageVersions = [];
			$info = [ 'id' => $id, 'controlWiki' => $wiki, 'revision' => $rev ];
			if ( $deployment->getId() === $this->getActiveId() ) {
				$info['active'] = true;
			}
			foreach ( $deployment->getPackages() as $package ) {
				$name = $package->getName();
				$version = $package->getVersion();
				$packageVersions[$name] = $version;
			}
			$info['packages'] = $packageVersions;
			$revIdsByWiki[$wiki][] = $rev;
			$infosByWiki[$wiki][$rev] = $info;
		}

		foreach ( $revIdsByWiki as $wiki => $revIds ) {
			$db = $this->dbProvider->getReplicaDatabase( $wiki );
			$res = $db->newSelectQueryBuilder()
				->select( [ 'rev_id', 'actor_user', 'actor_name', 'rev_timestamp', 'rev_deleted', 'comment_text' ] )
				->from( 'revision' )
				->join( 'actor', null, 'rev_actor=actor_id' )
				->join( 'comment', null, 'comment_id=rev_comment_id' )
				->where( [ 'rev_id' => $revIds ] )
				->caller( __METHOD__ )
				->fetchResultSet();
			foreach ( $res as $row ) {
				$deleted = (int)$row->rev_deleted;
				$infosByWiki[$wiki][$row->rev_id] += [
					'userText' => ( $deleted & RevisionRecord::DELETED_USER ) ? null : $row->actor_name,
					'timestamp' => wfTimestamp( TimestampFormat::ISO_8601, $row->rev_timestamp ),
					'summary' => ( $deleted & RevisionRecord::DELETED_COMMENT ) ? null : $row->comment_text
				];
			}
		}

		$response = $this->getResponseFactory()->createJson( [
			'deployments' => array_merge( ...array_values( $infosByWiki ) )
		] );
		if ( $this->permissionManager->isEveryoneAllowed( 'read' ) ) {
			$response->setHeader( 'Cache-Control', 'public, max-age=2, stale-while-revalidate=30' );
		}
		return $response;
	}

	private function getActiveId(): ?int {
		if ( $this->activeId === false ) {
			$this->activeId = $this->store->getActiveDeployment()?->getId();
		}
		return $this->activeId;
	}

	/** @inheritDoc */
	protected function getResponseBodySchema( string $method ): ?array {
		return [
			'type' => 'object',
			'required' => [ 'deployments' ],
			'properties' => [
				'deployments' => [
					'type' => 'array',
					'items' => Schema::DEPLOYMENT,
				]
			]
		];
	}
}
