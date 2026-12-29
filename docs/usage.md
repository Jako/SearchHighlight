The plugin in this package highlights the searched terms in the `searched` request parameter on the fly on the current displayed page. Only resources with an HTML or XHTML content type are changed.
If the request parameter `searchtype` is filled with `exactphrase`, only the full request in `searched` is highlighted.

The highlight result can be templated with a chunk that can be referenced in the MODX system settings.

## Link to a page with highlighting

SearchHighlight works on every page that is called with the searched terms in the
request, so the links in your search results have to contain them:

```html
<a href="[[~5? &searched=`apple pie`]]">Result</a>
<a href="[[~5? &searched=`apple pie` &searchtype=`exactphrase`]]">Result</a>
```

The first link highlights `apple` and `pie`, the second one only the phrase
`apple pie`.

## Show the searched terms

Add the marker `<!--search_terms-->` to the template or the content where the
searched terms and a link to remove the highlighting should be shown. The output
is templated with the chunk `tplSearchTerms`.

## Styling

SearchHighlight does not add any CSS, so the highlighting is not visible until you
style it, e.g.:

```css
.highlight {
    background-color: #ffef99;
}

.search_terms {
    margin-bottom: 1em;
}
```

The link to remove the highlighting in the default chunk has the class
`remove_highlight`.

## Limitations

- The protection of a disabled tag ends at its first closing tag. If you add a tag
  to `searchhighlight.disabledTags` that could be nested in itself (e.g. `div`),
  the text after the closing tag of the inner element is highlighted.
- The section markers take precedence over the disabled tags. With
  `searchhighlight.sections` activated, a marked section is highlighted even if it
  is inside a disabled tag (e.g. inside a `form`).

## System Settings

SearchHighlight uses the following system settings in the namespace `searchhighlight`.

| Key                                  | Name                            | Description                                                                                                                                                                                                                                    | Default                         |
|--------------------------------------|---------------------------------|------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|---------------------------------|
| searchhighlight.debug                | Debug                           | Log debug information in the MODX error log.                                                                                                                                                                                                   | No                              |
| searchhighlight.disabledTags         | Disabled Tags                   | Comma-separated list of HTML tags SearchHighlight does not replace text inside. Text inside of `script`, `style` and `textarea` is never replaced.                                                                                             | `head,form,select`              |
| searchhighlight.highlightClasses     | Search Highlight CSS Classnames | CSS classnames that are assigned to the found text on the current page. If multiple classnames are set, the first classname is added to every found text and each further classname to the search term at the same position.                   | `highlight`                     |
| searchhighlight.highlightTpl         | Highlight Template              | Template Chunk for the search highlight replacement.                                                                                                                                                                                           | `tplTermHighlight`              |
| searchhighlight.searchedRequestKey   | Searched Parameter Key          | Request parameter key that contains the searched terms.                                                                                                                                                                                        | `searched`                      |
| searchhighlight.searchTerms          | Search Terms Marker             | Marker that is replaced with the search terms.                                                                                                                                                                                                 | `<!--search_terms-->`           |
| searchhighlight.searchTermsTpl       | Search Terms Template           | Template Chunk for the search terms.                                                                                                                                                                                                           | `tplSearchTerms`                |
| searchhighlight.searchtypeRequestKey | Searchtype Request Key          | Request parameter key that contains the searchtype.                                                                                                                                                                                            | `searchtype`                    |
| searchhighlight.sections             | Restrict to Sections            | Highlight search terms only in sections marked with `<!-- SearchHighlightStart -->` and `<!-- SearchHighlightEnd -->`. The section markers can be changed with the settings `searchhighlight.sectionsStart` and `searchhighlight.sectionsEnd`. | No                              |
| searchhighlight.sectionsEnd          | Section End Marker              | Marker at the end of a section processed by SearchHighlight. The restriction to marked sections can be activated in the setting `searchhighlight.sections`.                                                                                    | `<!-- SearchHighlightEnd -->`   |
| searchhighlight.sectionsStart        | Section Start Marker            | Marker at the start of a section processed by SearchHighlight. The restriction to marked sections can be activated in the setting `searchhighlight.sections`.                                                                                  | `<!-- SearchHighlightStart -->` |
