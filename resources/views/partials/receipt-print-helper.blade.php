<style>
    @media print {
        @page {
            size: auto;
            margin: 8mm;
        }

        #printable-receipt,
        #printable-bill-receipt,
        #history-receipt-content {
            width: 100% !important;
            max-width: 80mm !important;
            margin: 0 auto !important;
            padding: 8px 6px !important;
            background: #ffffff !important;
            color: #000000 !important;
            border: none !important;
            border-radius: 0 !important;
            box-shadow: none !important;
            font-family: 'Courier New', Courier, monospace !important;
        }

        #printable-receipt *,
        #printable-bill-receipt *,
        #history-receipt-content * {
            color: #000000 !important;
            border-color: #000000 !important;
        }
    }
</style>

<script>
    function openMonochromeReceiptPrintWindow(receiptElementId, title) {
        const receiptEl = document.getElementById(receiptElementId);
        if (!receiptEl) return;

        const win = window.open('', '_blank', 'width=400,height=640');
        if (!win) {
            window.print();
            return;
        }

        const doc = win.document;
        doc.open();
        doc.write(
            '<!DOCTYPE html><html lang="id">' +
            '<' + 'head><meta charset="UTF-8"><title><' + '/title><' + '/head>' +
            '<' + 'body><' + '/body><' + '/html>'
        );
        doc.close();
        doc.title = title || "Struk Pembayaran - d'nale caffe";

        const style = doc.createElement('style');
        style.textContent = [
            '@page { size: auto; margin: 8mm; }',
            '* { box-sizing: border-box; }',
            'html, body { margin: 0; padding: 0; background: #ffffff; color: #000000; font-family: "Courier New", Courier, monospace; font-size: 11px; line-height: 1.38; }',
            '.receipt-sheet { width: 100%; max-width: 310px; margin: 10px auto; padding: 10px 8px; background: #ffffff; color: #000000; }',
            '.receipt-sheet h3, .receipt-sheet h4 { margin: 0 0 2px; font-size: 14px; font-weight: 700; letter-spacing: 0.04em; color: #000000; }',
            '.receipt-sheet p { margin: 0; color: #000000; }',
            '.text-center { text-align: center; }',
            '.flex { display: flex; justify-content: space-between; align-items: baseline; gap: 8px; margin-bottom: 2px; }',
            '.flex > span:first-child { text-align: left; flex: 1 1 auto; min-width: 0; word-break: break-word; }',
            '.flex > span:last-child, .flex > strong:last-child { text-align: right; flex: 0 0 auto; white-space: nowrap; font-variant-numeric: tabular-nums; }',
            '.font-bold, .font-semibold, .font-extrabold, .font-black, strong { font-weight: 700; color: #000000; }',
            '.uppercase { text-transform: uppercase; }',
            '.italic { font-style: italic; }',
            '.hidden { display: none !important; }',
            '.border-b { border-bottom: 1px dashed #000000; padding-bottom: 6px; margin-bottom: 6px; }',
            '.border-t { border-top: 1px dashed #000000; padding-top: 5px; margin-top: 4px; }',
            '.receipt-total-row { font-size: 12.5px; font-weight: 700; border-top: 1px dashed #000000; padding-top: 5px; margin-top: 4px; }',
            '.receipt-footer { text-align: center; padding-top: 6px; font-size: 10px; color: #000000; line-height: 1.35; }',
            '@media print { .receipt-sheet { max-width: 80mm; margin: 0 auto; padding: 2mm 1mm; } }'
        ].join('\n');
        doc.head.appendChild(style);

        const sheet = doc.createElement('div');
        sheet.className = 'receipt-sheet';
        sheet.innerHTML = receiptEl.innerHTML;
        doc.body.appendChild(sheet);

        win.focus();
        setTimeout(function () {
            win.print();
            win.close();
        }, 300);
    }
</script>
