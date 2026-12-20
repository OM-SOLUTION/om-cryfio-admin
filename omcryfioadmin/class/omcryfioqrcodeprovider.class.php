<?php

use RobThree\Auth\Providers\Qr\IQRCodeProvider;

require_once __DIR__.'/../vendor/autoload.php';
require_once TCPDF_PATH.'tcpdf_barcodes_2d.php';

/**
 * Draws QR codes for the TOTP library with the generator shipped with Dolibarr.
 * The image contains the user's secret, so it must never come from an online service.
 */
class OmCryfioQrCodeProvider implements IQRCodeProvider
{
	public function getQRCodeImage(string $qrText, int $size): string
	{
		// M is a medium level of error correction.
		$barcode = new TCPDF2DBarcode($qrText, 'QRCODE,M');
		// Width of one small square, so that the whole image is about $size pixels.
		$moduleSize = max(1, intdiv($size, $barcode->getBarcodeArray()['num_cols']));

		return $barcode->getBarcodeSVGcode($moduleSize, $moduleSize);
	}

	public function getMimeType(): string
	{
		return 'image/svg+xml';
	}
}
