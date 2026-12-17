# PDF Resource Library

## Shortcode

Use:

```text
[pdf_resource_library]
```

Example with options:

```text
[pdf_resource_library posts_per_page="12" columns="4" category="guides" orderby="date" order="DESC" show_excerpt="yes" show_category="yes" show_date="yes" show_filters="yes" pagination="ajax"]
```

## Admin Usage

1. Go to `PDF Resources > Add New`.
2. Enter the title, content, excerpt, featured image, and one or more PDF Categories.
3. In the `PDF Resource File` box, choose a PDF from the media library or paste an external PDF URL.
4. Publish the resource.
5. Add the shortcode to a page.

## Mailing List

- Open `PDF Resources > Mailing List` to review captured submissions.
- Use the search and filter controls to narrow records.
- Delete selected records with the bulk action form.
- Export all records from the CSV button.

## Reports

- Open `PDF Resources > Reports` to review total popup actions, submitted downloads, skipped downloads, conversion rate, and top resources.

## Developer Hooks

Filters:

- `pdfr_resource_query_args`
- `pdfr_card_classes`
- `pdfr_popup_content`
- `pdfr_pdf_url`
- `pdfr_subscriber_data`
- `pdfr_allow_download`

Actions:

- `pdfr_before_resource_grid`
- `pdfr_after_resource_grid`
- `pdfr_before_subscriber_insert`
- `pdfr_subscriber_created`
- `pdfr_download_recorded`
- `pdfr_before_pdf_open`

## Testing

1. Activate the plugin.
2. Create at least three PDF Resources with categories and PDF URLs.
3. Add the shortcode to a page and confirm responsive cards, filters, and pagination.
4. Click a card and verify the modal traps focus and closes with `Escape`.
5. Test `Skip and Download` and confirm the PDF opens in a new tab.
6. Submit a valid email and confirm the PDF opens only after the AJAX response.
7. Confirm the subscriber record appears in `Mailing List`.
8. Confirm the report totals increase after each download action.
