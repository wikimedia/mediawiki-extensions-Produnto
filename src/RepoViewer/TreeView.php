<?php

namespace MediaWiki\Extension\Produnto\RepoViewer;

use MediaWiki\Html\Html;

/**
 * A static HTML tree view formatter for showing a list of files in a package
 */
class TreeView {
	/** @var string[] */
	private array $paths;

	/** @var callable(string,string):(string)|null */
	private $leafLinker;

	/**
	 * Set the file paths. These must have slash-separated names.
	 *
	 * @param string[] $paths
	 * @return $this
	 */
	public function paths( array $paths ): self {
		$this->paths = $paths;
		return $this;
	}

	/**
	 * Set a callback to wrap leaf nodes (files) of the tree.
	 *
	 * @param callable(string,string):(string) $linker The parameters to the
	 *   callback are the file path and the HTML-escaped final component of
	 *   the path, which can be used as a link label. The callback can
	 *   wrap the label and return the HTML.
	 * @return $this
	 */
	public function leafLinker( callable $linker ): self {
		$this->leafLinker = $linker;
		return $this;
	}

	/**
	 * Render the tree view.
	 *
	 * @return string HTML
	 */
	public function getHtml(): string {
		$paths = $this->toRecursive( $this->paths );
		$this->sort( $paths );
		$html = '';
		$this->doPath( $html, '', $paths, 0 );
		return Html::rawElement( 'ul', [], $html );
	}

	/**
	 * Convert an array of slash-separated paths to a recursive array
	 * where the component names are in the keys, and the value is
	 * either the child path array or true for a leaf node.
	 */
	private function toRecursive( array $paths ): array {
		$root = [];
		foreach ( $paths as $path ) {
			$dir =& $root;
			$components = explode( '/', $path );
			$n = count( $components );
			for ( $i = 0; $i < $n - 1; $i++ ) {
				$component = $components[$i];
				if ( !isset( $dir[$component] ) ) {
					$dir[$component] = [];
				}
				$dir =& $dir[$component];
			}
			$dir[$components[$n - 1]] = true;
		}
		return $root;
	}

	/**
	 * Sort a recursive array
	 */
	private function sort( array &$paths ): void {
		foreach ( $paths as &$child ) {
			if ( is_array( $child ) ) {
				$this->sort( $child );
			}
		}
		ksort( $paths );
	}

	/**
	 * Recursively render a directory
	 */
	private function doPath( string &$html, string $basePath, array $curPaths, int $indent ): void {
		$indentPx = $indent * 16;
		foreach ( $curPaths as $component => $children ) {
			$fullPath = $basePath === '' ? $component : $basePath . '/' . $component;
			$labelHtml = htmlspecialchars( $component, ENT_NOQUOTES );
			if ( $children === true ) {
				$linkHtml = $this->leafLinker ? ( $this->leafLinker )( $fullPath, $labelHtml ) : null;
				if ( $linkHtml === null ) {
					$linkHtml = $labelHtml;
				}
				$html .= Html::rawElement(
					'li',
					[ 'style' => "margin-inline-start: {$indentPx}px" ],
					$linkHtml
				);
			} else {
				$html .= Html::rawElement(
					'li',
					[
						'class' => 'ext-produnto-viewer-folder',
						'style' => "margin-inline-start: {$indentPx}px"
					],
					$labelHtml
				);
				$this->doPath( $html, $fullPath, $children, $indent + 1 );
			}
		}
	}

}
