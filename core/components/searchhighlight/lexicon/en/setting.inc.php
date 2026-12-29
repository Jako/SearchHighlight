<?php
/**
 * Setting Lexicon Entries for SearchHighlight
 *
 * @package searchhighlight
 * @subpackage lexicon
 */
$_lang['setting_searchhighlight.debug'] = 'Debug';
$_lang['setting_searchhighlight.debug_desc'] = 'Log debug information in the MODX error log.';
$_lang['setting_searchhighlight.disabledTags'] = 'Disabled Tags';
$_lang['setting_searchhighlight.disabledTags_desc'] = 'Comma-separated list of HTML tags SearchHighlight does not replace text inside. Text inside of `script`, `style` and `textarea` is never replaced.';
$_lang['setting_searchhighlight.highlightClasses'] = 'Search Highlight CSS Classnames';
$_lang['setting_searchhighlight.highlightClasses_desc'] = 'CSS classnames that are assigned to the found text on the current page. If multiple classnames are set, the first classname is added to every found text and each further classname to the search term at the same position.';
$_lang['setting_searchhighlight.highlightTpl'] = 'Highlight Template';
$_lang['setting_searchhighlight.highlightTpl_desc'] = 'Template Chunk for the search highlight replacement.';
$_lang['setting_searchhighlight.searchedRequestKey'] = 'Searched Parameter Key';
$_lang['setting_searchhighlight.searchedRequestKey_desc'] = 'Request parameter key that contains the searched terms.';
$_lang['setting_searchhighlight.searchTerms'] = 'Search Terms Marker';
$_lang['setting_searchhighlight.searchTerms_desc'] = 'Marker that is replaced with the search terms.';
$_lang['setting_searchhighlight.searchTermsTpl'] = 'Search Terms Template';
$_lang['setting_searchhighlight.searchTermsTpl_desc'] = 'Template Chunk for the search terms.';
$_lang['setting_searchhighlight.searchtypeRequestKey'] = 'Searchtype Request Key';
$_lang['setting_searchhighlight.searchtypeRequestKey_desc'] = 'Request parameter key that contains the searchtype.';
$_lang['setting_searchhighlight.sections'] = 'Restrict to Sections';
$_lang['setting_searchhighlight.sections_desc'] = 'Highlight search terms only in sections marked with `&lt;!-- SearchHighlightStart --&gt;` and `&lt;!-- SearchHighlightEnd --&gt;`. The section markers can be changed with the settings `searchhighlight.sectionsStart` and `searchhighlight.sectionsEnd`.';
$_lang['setting_searchhighlight.sectionsEnd'] = 'Section End Marker';
$_lang['setting_searchhighlight.sectionsEnd_desc'] = 'Marker at the end of a section processed by SearchHighlight. The restriction to marked sections can be activated in the setting `searchhighlight.sections`.';
$_lang['setting_searchhighlight.sectionsStart'] = 'Section Start Marker';
$_lang['setting_searchhighlight.sectionsStart_desc'] = 'Marker at the start of a section processed by SearchHighlight. The restriction to marked sections can be activated in the setting `searchhighlight.sections`.';
