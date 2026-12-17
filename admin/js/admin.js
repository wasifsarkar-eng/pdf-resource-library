jQuery(($) => {
  let frame;

  $(document).on('click', '.pdfr-select-pdf', function () {
    const input = $('#pdfr_pdf_url');
    const label = $('.pdfr-selected-name');

    if (frame) {
      frame.open();
      return;
    }

    frame = wp.media({
      title: pdfrAdmin?.selectPdf || 'Select PDF',
      button: {
        text: pdfrAdmin?.usePdf || 'Use this PDF',
      },
      library: {
        type: 'application/pdf',
      },
      multiple: false,
    });

    frame.on('select', () => {
      const attachment = frame.state().get('selection').first().toJSON();
      input.val(attachment.url);
      label.text(attachment.filename || attachment.url);
    });

    frame.open();
  });

  $(document).on('click', '.pdfr-remove-pdf', function () {
    $('#pdfr_pdf_url').val('');
    $('.pdfr-selected-name').text('No PDF selected.');
  });

  $(document).on('change', '.pdfr-select-all', function () {
    $('input[name="subscriber_ids[]"]').prop('checked', $(this).is(':checked'));
  });
});
