/* Local QR display only. No requests are sent to a bank or QR service. */
for (const canvas of document.querySelectorAll("[data-transfer-qr]")) {
  try {
    const code = qrcode(0, "M");
    code.addData(canvas.dataset.transferQr, "Byte");
    code.make();
    const modules = code.getModuleCount();
    const quiet = 4;
    const scale = Math.floor(300 / (modules + quiet * 2));
    canvas.width = canvas.height = (modules + quiet * 2) * scale;
    const context = canvas.getContext("2d");
    context.fillStyle = "#fff";
    context.fillRect(0, 0, canvas.width, canvas.height);
    context.fillStyle = "#000";
    for (let row = 0; row < modules; row++) {
      for (let col = 0; col < modules; col++) {
        if (code.isDark(row, col)) context.fillRect((col + quiet) * scale, (row + quiet) * scale, scale, scale);
      }
    }
    canvas.hidden = false;
  } catch {
    // The visible transfer details are available if QR rendering fails.
  }
}
