<?php
/**
 * @package searchhighlight
 * @subpackage plugin
 */

namespace TreehillStudio\SearchHighlight\Plugins\Events;

use TreehillStudio\SearchHighlight\Plugins\Plugin;

class OnWebPagePrerender extends Plugin
{
    /**
     * Only process HTML resources, the replacements would break i.e. JSON or XML
     *
     * @return bool
     */
    public function init()
    {
        $contentType = $this->modx->resource->getOne('ContentType');

        $isHtml = !$contentType || in_array($contentType->get('mime_type'), ['text/html', 'application/xhtml+xml']);
        if (!$isHtml && isset($_REQUEST[$this->searchhighlight->getOption('searchedRequestKey')])) {
            $this->searchhighlight->logDebug('Skipped the resource with the content type', $contentType->get('mime_type'));
        }

        return $isHtml;
    }

    public function process()
    {
        $highlightTpl = $this->searchhighlight->getOption('highlightTpl');
        $searchTermsTpl = $this->searchhighlight->getOption('searchTermsTpl');

        $output = $this->modx->resource->_output;
        $terms = $this->searchhighlight->getTerms($highlightTpl);
        $output = $this->searchhighlight->highlightTerms($output, $terms);
        $output = $this->searchhighlight->showTerms($output, $searchTermsTpl);
        $this->modx->resource->_output = $output;
    }
}
