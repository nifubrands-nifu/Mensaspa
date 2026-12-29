# MensaSpa macOS Printer Bridge

Requires macOS with CUPS printing enabled and Python 3. Start the `.command` file, enter the exact MensaSpa site origin, then keep Terminal open. The bridge binds only to `127.0.0.1:17891` and rejects other browser origins.

In Admin → Tools → Printer Setup, choose **macOS printer (CUPS / AirPrint)**, discover printers, select one and save. The printer must already be installed in System Settings → Printers & Scanners.

The bridge supports discovery, test jobs and text receipt jobs. For a receipt with the MensaSpa logo and full styled layout, use **Browser print** on the receipt page; raster/logo output varies by printer and driver.

If macOS blocks the launcher, right-click it and choose Open. Check CUPS with `lpstat -p`. Do not expose the bridge beyond loopback.
