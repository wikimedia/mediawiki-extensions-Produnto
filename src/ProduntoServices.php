<?php

namespace MediaWiki\Extension\Produnto;

use MediaWiki\Extension\Produnto\Fetcher\Fetcher;
use MediaWiki\Extension\Produnto\Manifest\ManifestFactory;
use MediaWiki\Extension\Produnto\RepoViewer\RepoLinker;
use MediaWiki\Extension\Produnto\Runtime\RuntimeFactory;
use MediaWiki\Extension\Produnto\Sandbox\SandboxStore;
use MediaWiki\Extension\Produnto\Server\ServerContainer;
use MediaWiki\Extension\Produnto\Store\PackageProtectionStore;
use MediaWiki\Extension\Produnto\Store\ProduntoStore;
use MediaWiki\Extension\Produnto\Updater\AuthorizingPageSaverFactory;
use MediaWiki\Extension\Produnto\Updater\Updater;
use MediaWiki\MediaWikiServices;
use Wikimedia\Services\ServiceContainer;

class ProduntoServices {
	private readonly ServiceContainer $services;

	public function __construct(
		?ServiceContainer $services = null
	) {
		$this->services = $services ?? MediaWikiServices::getInstance();
	}

	public function getAuthorizingPageSaverFactory(): AuthorizingPageSaverFactory {
		return $this->services->get( 'Produnto.AuthorizingPageSaverFactory' );
	}

	public function getFetcher(): Fetcher {
		return $this->services->get( 'Produnto.Fetcher' );
	}

	public function getManifestFactory(): ManifestFactory {
		return $this->services->get( 'Produnto.ManifestFactory' );
	}

	public function getPackageProtectionStore(): PackageProtectionStore {
		return $this->services->get( 'Produnto.PackageProtectionStore' );
	}

	public function getRepoLinker(): RepoLinker {
		return $this->services->get( 'Produnto.RepoLinker' );
	}

	public function getRuntimeFactory(): RuntimeFactory {
		return $this->services->get( 'Produnto.RuntimeFactory' );
	}

	public function getSandboxStore(): SandboxStore {
		return $this->services->get( 'Produnto.SandboxStore' );
	}

	public function getServerContainer(): ServerContainer {
		return $this->services->get( 'Produnto.ServerContainer' );
	}

	public function getStore(): ProduntoStore {
		return $this->services->get( 'Produnto.Store' );
	}

	public function getUpdater(): Updater {
		return $this->services->get( 'Produnto.Updater' );
	}
}
