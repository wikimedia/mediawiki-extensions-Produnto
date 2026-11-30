<?php

namespace MediaWiki\Extension\Produnto\Updater;

use MediaWiki\Extension\Produnto\Store\PackageProtectionStore;
use MediaWiki\Page\PageStore;
use MediaWiki\Permissions\Authority;
use MediaWiki\Storage\PageUpdaterFactory;

class AuthorizingPageSaverFactory {
	public function __construct(
		private readonly PageStore $pageStore,
		private readonly PageUpdaterFactory $pageUpdaterFactory,
		private readonly PackageProtectionStore $packageProtection,
		private readonly Updater $updater,
	) {
	}

	public function create( Authority $authority ): AuthorizingPageSaver {
		return new AuthorizingPageSaver(
			$this->pageStore, $this->pageUpdaterFactory, $this->updater, $this->packageProtection,
			$authority );
	}
}
