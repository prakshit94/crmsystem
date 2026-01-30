<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;

class CodSlipController extends Controller
{
    public function store(Order $order)
    {
        if ($order->codSlip()->exists()) {
            return back()->withErrors(['cod' => 'COD slip already exists.']);
        }

        abort_if(empty($order->shipping_address), 422, 'Shipping address missing');

        DB::transaction(function () use ($order) {

            $lines = preg_split('/\r\n|\r|\n/', $order->shipping_address ?? '');

            // Default values (NA if not found)
            $data = [
                'address'     => 'NA',
                'landmark'    => 'NA',
                'post_office' => 'NA',
                'village'     => 'NA',
                'taluka'      => 'NA',
                'district'    => 'NA',
                'state'       => 'NA',
                'pincode'     => 'NA',
                'country'     => 'India',
            ];

            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '') continue;

                // Ignore junk fields
                if (preg_match('/^(label|name|phone)/i', $line)) {
                    continue;
                }

                // Address
                if (preg_match('/^address(\s+line\s*1)?\s*:/i', $line)) {
                    $data['address'] = $this->onlyValue($line);
                }

                // Landmark
                elseif (preg_match('/^landmark\s*:/i', $line)) {
                    $data['landmark'] = $this->onlyValue($line);
                }

                // Post Office
                elseif (preg_match('/^post office\s*:/i', $line)) {
                    $data['post_office'] = $this->onlyValue($line);
                }

                // Village
                elseif (preg_match('/^village\s*:/i', $line)) {
                    $data['village'] = $this->onlyValue($line);
                }

                // Taluka
                elseif (preg_match('/^taluka\s*:/i', $line)) {
                    $data['taluka'] = $this->onlyValue($line);
                }

                // District
                elseif (preg_match('/^district\s*:/i', $line)) {
                    $data['district'] = $this->onlyValue($line);
                }

                // State & Pincode
                elseif (preg_match('/^state/i', $line)) {
                    preg_match('/\b\d{6}\b/', $line, $m);
                    $data['pincode'] = $m[0] ?? 'NA';

                    $state = $this->onlyValue($line);
                    $state = str_replace($data['pincode'], '', $state);
                    $data['state'] = trim($state, ' -');
                }

                // Country
                elseif (preg_match('/^country\s*:/i', $line)) {
                    $data['country'] = $this->onlyValue($line);
                }
            }

            // Fallback pincode anywhere
            if ($data['pincode'] === 'NA') {
                preg_match('/\b\d{6}\b/', $order->shipping_address, $m);
                $data['pincode'] = $m[0] ?? 'NA';
            }

            // Build clean address text (NO mismatches possible)
            $address = implode("\n", [
                'Address: '     . $data['address'],
                'Landmark: '    . $data['landmark'],
                'Post Office: ' . $data['post_office'],
                'Village: '     . $data['village'],
                'Taluka: '      . $data['taluka'],
                'District: '    . $data['district'],
                'State: '       . $data['state'],
                'Pincode: '     . $data['pincode'],
                'Country: '     . $data['country'],
            ]);

            $order->codSlip()->create([
                'customer_name' => $order->customer_name,
                'mobile'        => $order->customer_phone,
                'alt_mobile'    => $order->alternate_phone,
                'address'       => $address,
                'cod_amount'    => $order->grand_total,
            ]);
        });

        return back()->with('success', 'COD Slip generated.');
    }

    public function download(Order $order)
    {
        $slip = $order->codSlip;
        abort_if(! $slip, 404);

        return Pdf::loadView('cod.show', compact('order', 'slip'))
            ->setPaper('A4')
            ->download('COD-' . $order->id . '.pdf');
    }

    public function print(Order $order)
    {
        $slip = $order->codSlip;
        abort_if(! $slip, 404);

        return view('cod.print', compact('order', 'slip'));
    }

    /**
     * Remove everything before colon
     */
    private function onlyValue(string $line): string
    {
        return trim(preg_replace('/^.*?:\s*/', '', $line));
    }
}
