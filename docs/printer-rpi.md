# Printer setup on the Raspberry Pi

The application expects the **host Raspberry Pi OS** to own the USB printer via
CUPS. Docker should submit jobs to CUPS; Docker should not own the printer device
directly.

## 1. Install and enable CUPS on the Raspberry Pi

```bash
sudo apt update
sudo apt install cups
sudo systemctl enable --now cups
```

## 2. Add the USB printer in CUPS

1. Connect the printer by USB to the Raspberry Pi.
2. Open the CUPS admin page on the Pi.
3. Add the printer and choose the correct driver/PPD.
4. Note the queue name you assign to it.

You can inspect available queues on the Pi with:

```bash
lpstat -p
lpstat -v
```

## 3. Start the application with the Raspberry Pi override

```bash
docker compose -f docker-compose.yml -f docker-compose.rpi.yml up -d --build
```

That override mounts `/run/cups/cups.sock` from the Raspberry Pi host into the
`web` container so the app can submit jobs to the local CUPS daemon without
exposing the printer over the network.

The web container also prepares the mounted `data/print-jobs/` directory at
startup so Apache/PHP can stage uploaded PDFs there before sending them to CUPS.

## 4. Configure the queue in the web UI

Open:

```text
http://<raspberry-pi-ip>:8080/printer/
```

Use:

- `Local CUPS on this Raspberry Pi`
- the CUPS queue name from step 2
- your desired defaults for tray, duplex, resolution, and density

The page will show whether CUPS is reachable and whether the configured queue is
available before you print.
