<?php
/**
 * SearchHighlight
 *
 * Copyright 2015-2026 by Thomas Jakobi <office@treehillstudio.com>
 *
 * @package searchhighlight
 * @subpackage classfile
 */

namespace TreehillStudio\SearchHighlight;

use modX;

/**
 * class SearchHighlight
 */
class SearchHighlight
{
    /**
     * A reference to the modX instance
     * @var modX $modx
     */
    public $modx;

    /**
     * The namespace
     * @var string $namespace
     */
    public $namespace = 'searchhighlight';

    /**
     * The package name
     * @var string $packageName
     */
    public $packageName = 'SearchHighlight';

    /**
     * The version
     * @var string $version
     */
    public $version = '2.2.1';

    /**
     * The class options
     * @var array $options
     */
    public $options = [];

    /**
     * The requests array
     * @var array $requests
     */
    public $requests = [];

    /**
     * The found request
     * @var array $found
     */
    public $found = [];

    /**
     * SearchHighlight constructor
     *
     * @param modX $modx A reference to the modX instance.
     * @param array $options An array of options. Optional.
     */
    public function __construct(modX &$modx, $options = [])
    {
        $this->modx =& $modx;

        $corePath = $this->getOption('core_path', $options, $this->modx->getOption('core_path', null, MODX_CORE_PATH) . 'components/' . $this->namespace . '/');
        $assetsPath = $this->getOption('assets_path', $options, $this->modx->getOption('assets_path', null, MODX_ASSETS_PATH) . 'components/' . $this->namespace . '/');
        $assetsUrl = $this->getOption('assets_url', $options, $this->modx->getOption('assets_url', null, MODX_ASSETS_URL) . 'components/' . $this->namespace . '/');
        $modxversion = $this->modx->getVersionData();

        // Load some default paths for easier management
        $this->options = array_merge([
            'namespace' => $this->namespace,
            'version' => $this->version,
            'corePath' => $corePath,
            'modelPath' => $corePath . 'model/',
            'vendorPath' => $corePath . 'vendor/',
            'chunksPath' => $corePath . 'elements/chunks/',
            'pagesPath' => $corePath . 'elements/pages/',
            'snippetsPath' => $corePath . 'elements/snippets/',
            'pluginsPath' => $corePath . 'elements/plugins/',
            'controllersPath' => $corePath . 'controllers/',
            'processorsPath' => $corePath . 'processors/',
            'templatesPath' => $corePath . 'templates/',
            'assetsPath' => $assetsPath,
            'assetsUrl' => $assetsUrl,
            'jsUrl' => $assetsUrl . 'js/',
            'cssUrl' => $assetsUrl . 'css/',
            'imagesUrl' => $assetsUrl . 'images/',
            'connectorUrl' => $assetsUrl . 'connector.php',
        ], $options);

        // Add default options
        $this->options = array_merge($this->options, [
            'debug' => (bool)$this->getOption('debug', $options, false),
            'modxversion' => $modxversion['version'],
            'disabledTags' => $this->getOption('disabledTags', $options, 'head,form,select'),
            'highlightClasses' => $this->getOption('highlightClasses', $options, 'highlight'),
            'highlightTpl' => $this->getOption('highlightTpl', $options, 'tplTermHighlight'),
            'searchedRequestKey' => $this->getOption('searchedRequestKey', $options, 'searched'),
            'searchTerms' => $this->getOption('searchTerms', $options, '<!--search_terms-->'),
            'searchTermsTpl' => $this->getOption('searchTermsTpl', $options, 'tplSearchTerms'),
            'searchtypeRequestKey' => $this->getOption('searchtypeRequestKey', $options, 'searchtype'),
            'sections' => (bool)$this->getOption('sections', $options, false),
            'sectionsEnd' => $this->getOption('sectionsEnd', $options, '<!-- SearchHighlightEnd -->'),
            'sectionsStart' => $this->getOption('sectionsStart', $options, '<!-- SearchHighlightStart -->'),
        ]);

        $lexicon = $this->modx->getService('lexicon', 'modLexicon');
        $lexicon->load($this->namespace . ':default');
    }

    /**
     * Get a local configuration option or a namespaced system setting by key.
     *
     * @param string $key The option key to search for.
     * @param array $options An array of options that override local options.
     * @param mixed $default The default value returned if the option is not found locally or as a
     * namespaced system setting; by default this value is null.
     * @return mixed The option value or the default value specified.
     */
    public function getOption($key, $options = [], $default = null)
    {
        $option = $default;
        if (!empty($key) && is_string($key)) {
            if ($options != null && array_key_exists($key, $options)) {
                $option = $options[$key];
            } elseif (array_key_exists($key, $this->options)) {
                $option = $this->options[$key];
            } elseif (array_key_exists("$this->namespace.$key", $this->modx->config)) {
                $option = $this->modx->getOption("$this->namespace.$key");
            }
        }
        return $option;
    }

    /**
     * Log a message in the MODX error log, if the debug setting is activated
     *
     * @param string $message
     * @param mixed $data Optional data, that is logged as JSON
     */
    public function logDebug($message, $data = null)
    {
        if (!$this->getOption('debug')) {
            return;
        }
        if ($data !== null) {
            // The data could contain user input, so encode line breaks and limit the length
            $message .= ': ' . substr(json_encode($data, JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR), 0, 500);
        }
        $modx = $this->modx;
        $modx->log($modx::LOG_LEVEL_ERROR, $message, '', 'SearchHighlight');
    }

    /**
     * Get the value of a request parameter as string
     *
     * @param string $key
     * @return string
     */
    private function getRequestString($key)
    {
        $value = $_REQUEST[$key] ?? '';
        // Ignore arrays and invalid UTF-8
        return (is_string($value) && preg_match('//u', $value)) ? $value : '';
    }

    /**
     * Get the list of searched words or the searched phrase
     *
     * @return array
     */
    private function getSearchArray()
    {
        $search = trim(strip_tags($this->getRequestString($this->getOption('searchedRequestKey'))));
        if ($search === '') {
            return [];
        }
        if ($this->getRequestString($this->getOption('searchtypeRequestKey')) === 'exactphrase') {
            return [$search];
        }
        return array_values(array_unique(preg_split('~\s+~u', $search, -1, PREG_SPLIT_NO_EMPTY)));
    }

    /**
     * Encode a searched term before it is used in a chunk. The term is user input,
     * that must not contain html markup or MODX (or Fenom) tags.
     *
     * @param string $term
     * @return string
     */
    private function encodeTerm($term)
    {
        return strtr(htmlspecialchars($term, ENT_QUOTES, 'UTF-8', false), [
            '[' => '&#91;',
            ']' => '&#93;',
            '{' => '&#123;',
            '}' => '&#125;',
            '`' => '&#96;',
        ]);
    }

    /**
     * Get the regular expression for a term. Special characters could be encoded
     * as named, decimal or hexadecimal html entities in the page.
     *
     * @param string $term
     * @return string
     */
    private function getTermPattern($term)
    {
        $pattern = '';
        foreach (preg_split('~~u', $term, -1, PREG_SPLIT_NO_EMPTY) ?: [$term] as $char) {
            if (!preg_match('~[&<>"\'\x{80}-\x{10FFFF}]~u', $char)) {
                $pattern .= preg_quote($char, '~');
                continue;
            }
            // Numeric entities are case-sensitive, so both cases are needed
            $alternatives = [preg_quote(htmlentities($char, ENT_QUOTES, 'UTF-8'), '~')];
            // Numeric entities are only found with the mbstring extension
            $variants = function_exists('mb_ord') ? array_unique([mb_strtolower($char, 'UTF-8'), mb_strtoupper($char, 'UTF-8')]) : [];
            foreach ($variants as $variant) {
                if (mb_strlen($variant, 'UTF-8') === 1) {
                    $codepoint = mb_ord($variant, 'UTF-8');
                    $alternatives[] = '&#0*' . $codepoint . ';';
                    $alternatives[] = '&#x0*' . dechex($codepoint) . ';';
                }
            }
            $alternatives[] = preg_quote($char, '~');
            $pattern .= '(?:' . implode('|', array_unique($alternatives)) . ')';
        }
        // A term ending with the start of an html entity must not split that entity
        if (preg_match('~&#?[a-z\d]*$~i', $term)) {
            $pattern .= '(?![#a-z\d]*;)';
        }
        return $pattern;
    }

    /**
     * Get the searched terms
     *
     * @param string $chunkName
     * @return array
     */
    public function getTerms($chunkName)
    {
        $highlightClasses = explode(' ', $this->getOption('highlightClasses'));

        $searchArray = $this->getSearchArray();
        $searchedKey = $this->getOption('searchedRequestKey');
        if (isset($_REQUEST[$searchedKey])) {
            if ($searchArray) {
                $this->logDebug('Search terms', $searchArray);
            } else {
                $this->logDebug('No valid search terms in the request parameter', $_REQUEST[$searchedKey]);
            }
        }

        $terms = [];
        foreach ($searchArray as $key => $value) {
            // Consider all possible combinations
            $wordEntities = array_unique([
                $value,
                htmlentities($value, ENT_NOQUOTES, 'UTF-8'),
                htmlentities($value, ENT_COMPAT, 'UTF-8'),
                htmlentities($value, ENT_QUOTES, 'UTF-8'),
            ]);
            foreach ($wordEntities as $wordEntity) {
                $terms[$wordEntity] = trim($this->modx->getChunk($chunkName, [
                    'term' => $this->encodeTerm($wordEntity),
                    'class' => $highlightClasses[0] . ((isset($highlightClasses[$key + 1])) ? ' ' . $highlightClasses[$key + 1] : ''),
                ]), "\r\n");
                if (trim($terms[$wordEntity]) === '') {
                    $this->logDebug('The highlight chunk is missing or empty', $chunkName);
                }
            }
        }
        return $terms;
    }

    /**
     * Highlight searched terms in the text
     *
     * @param string $text
     * @param array $terms
     * @return string
     */
    public function highlightTerms($text, $terms)
    {
        $sectionsStart = (string)$this->getOption('sectionsStart');
        $sectionsEnd = (string)$this->getOption('sectionsEnd');
        $markers = [$sectionsStart, $sectionsEnd];

        // Longer terms have to be matched first
        uksort($terms, function ($a, $b) {
            return strlen((string)$b) - strlen((string)$a);
        });
        $words = [];
        $replacements = [];
        foreach ($terms as $term => $replacement) {
            // Numeric array keys are integers
            $term = (string)$term;
            if ($term !== '') {
                $words[] = $term;
                $replacements[] = $replacement;
            }
        }

        if (!$this->getOption('sections', null, false) || $sectionsStart === '' || $sectionsEnd === '') {
            return $this->highlightSegment(str_replace($markers, '', $text), $words, $replacements);
        }

        // Highlight only inside the section markers
        $splitEx = '~(' . preg_quote($sectionsStart, '~') . '.*?' . preg_quote($sectionsEnd, '~') . ')~isu';
        $sections = preg_split($splitEx, $text, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($sections === false) {
            return str_replace($markers, '', $text);
        }
        foreach ($sections as $key => $section) {
            // The captured delimiters have odd keys
            $section = str_ireplace($markers, '', $section);
            $sections[$key] = ($key % 2) ? $this->highlightSegment($section, $words, $replacements) : $section;
        }

        return str_replace($markers, '', implode('', $sections));
    }

    /**
     * Highlight the terms in the text nodes of a part of the page
     *
     * @param string $text
     * @param array $words
     * @param array $replacements
     * @return string
     */
    private function highlightSegment($text, $words, $replacements)
    {
        if (!$words) {
            return $text;
        }

        // Scripts, styles and textareas could not contain markup
        $disabledTags = array_merge(
            array_map('trim', explode(',', $this->getOption('disabledTags'))),
            ['script', 'style', 'textarea']
        );
        // No replacements in comments, between disabled tags and in html tags
        $protected = ['<!--.*?-->'];
        foreach (array_unique(array_filter($disabledTags)) as $disabledTag) {
            $disabledTag = preg_quote($disabledTag, '~');
            $protected[] = '<' . $disabledTag . '(?=[\s/>]).*?</' . $disabledTag . '\s*>';
        }
        $protected[] = '</?[a-z](?:=\s*+(?:"[^"]*+"|\'[^\']*+\')|[^>=]++|=)*+>';
        $protected[] = '<[!?][^>]*+>';
        // And not in the search terms marker
        $searchTerms = (string)$this->getOption('searchTerms');
        if ($searchTerms !== '') {
            array_unshift($protected, preg_quote($searchTerms, '~'));
        }
        $parts = preg_split('~(' . implode('|', $protected) . ')~isu', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($parts === false) {
            $this->logDebug('The page could not be split, PCRE error code', preg_last_error());
            return $text;
        }

        // One group per term, html entities are consumed as a whole, if no term matches them
        $pattern = '~' . implode('|', array_map(function ($word) {
                return '(' . $this->getTermPattern($word) . ')';
            }, $words)) . '|&(?:#\d+|#x[\da-f]+|[a-z][a-z\d]*);~iu';
        $found = 0;
        $replace = function ($matches) use ($words, $replacements, &$found) {
            foreach ($words as $key => $word) {
                if (isset($matches[$key + 1]) && $matches[$key + 1] !== '') {
                    $found++;
                    return $this->insertMatch($replacements[$key], $word, $matches[0]);
                }
            }
            return $matches[0];
        };

        foreach ($parts as $key => $part) {
            // The captured protected parts have odd keys
            if (!($key % 2)) {
                $result = preg_replace_callback($pattern, $replace, $part);
                if ($result === null) {
                    $this->logDebug('The terms could not be highlighted, PCRE error code', preg_last_error());
                } else {
                    $parts[$key] = $result;
                }
            }
        }

        $this->logDebug('Highlighted matches', $found);

        return implode('', $parts);
    }

    /**
     * Replace the term in the text nodes of the rendered chunk with the matched text
     *
     * @param string $replacement
     * @param string $term
     * @param string $match
     * @return string
     */
    private function insertMatch($replacement, $term, $match)
    {
        // Don't remove the found text, i.e. if the highlight chunk is missing
        if (trim($replacement) === '') {
            return $match;
        }
        $parts = preg_split('~(<[^>]*+>)~', $replacement, -1, PREG_SPLIT_DELIM_CAPTURE);
        foreach ($parts as $key => $part) {
            if (!($key % 2)) {
                // strtr() does not replace again inside the inserted match
                $parts[$key] = strtr($part, [$this->encodeTerm($term) => $match, $term => $match]);
            }
        }
        return implode('', $parts);
    }

    /**
     * Show search terms
     *
     * @param string $text
     * @param string $chunkName
     * @return string
     */
    public function showTerms($text, $chunkName)
    {
        $searchArray = $this->getSearchArray();
        $marker = (string)$this->getOption('searchTerms');

        if ($searchArray && $marker !== '' && strpos($text, $marker) !== false) {
            $parameters = $this->modx->request->getParameters();
            $url = (isset($parameters[$this->modx->getOption('request_param_alias')])) ? $parameters[$this->modx->getOption('request_param_alias')] : $this->modx->makeUrl($this->modx->resource->get('id'));
            unset($parameters[$this->getOption('searchedRequestKey')]);
            unset($parameters[$this->getOption('searchtypeRequestKey')]);
            if ($parameters) {
                // The url already contains a query string without friendly URLs
                $url .= ((strpos($url, '?') === false) ? '?' : '&') . http_build_query($parameters);
            }
            $highlightText = $this->modx->getChunk($chunkName, [
                'terms' => implode(', ', array_map([$this, 'encodeTerm'], $searchArray)),
                'url' => $url
            ]);
            $text = str_replace($marker, $highlightText, $text);
            $this->logDebug('Replaced the search terms marker, link to remove the highlighting', $url);
        }

        return $text;
    }
}
