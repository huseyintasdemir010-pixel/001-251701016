<?php
// Öğrenci No: 251701016 (Oyun No: 701016)
declare(strict_types=1);

function adim(array $s, string $a): array {
    if ($s['bitti']) {
        return $s;
    }

    if ($a === 'M') {
        if ($s['gunluk_musteri'] >= 5) {
            return $s;
        }

        $s['musteri_sira']++;
        $s['gunluk_musteri']++;

        $kisi = musteri((int)$s['no'], (int)$s['musteri_sira']);
        $urunAnahtar = $kisi['urun'];
        $urunIsim = $s['urunler'][$urunAnahtar]['ad'];
        $kayitMetni = "👤 {$kisi['ad']} ({$kisi['tip']}, bütçe {$kisi['butce']} TL) {$urunIsim} istiyor";

        if ($s['elektrik'] > 0) {
            $s['elektrik']--;
            $s['memnuniyet'] = max(0, $s['memnuniyet'] - 8);
            $s['seri'] = 0;
            $s['gunluk_ret']++;
            $s['log'][] = "{$kayitMetni} → Satış yok";
        } else {
            $talepMiktar = $s['yogunluk'] ? 2 : 1;
            $s['yogunluk'] = false;

            if ($s['urunler'][$urunAnahtar]['stok'] <= 0) {
                $s['memnuniyet'] = max(0, $s['memnuniyet'] - 5);
                $s['seri'] = 0;
                $s['gunluk_ret']++;
                $s['log'][] = "{$kayitMetni} → Satış yok";
            } else {
                $satilanMiktar = min($talepMiktar, $s['urunler'][$urunAnahtar]['stok']);
                $odenecek = $s['urunler'][$urunAnahtar]['fiyat'] * $satilanMiktar;

                if ($kisi['tip'] === 'Öğrenci' || $kisi['tip'] === 'Burslu Öğrenci') {
                    $odenecek -= intdiv($odenecek * 10, 100);
                }

                if ($kisi['butce'] < $odenecek) {
                    $s['memnuniyet'] = max(0, $s['memnuniyet'] - 2);
                    $s['seri'] = 0;
                    $s['gunluk_ret']++;
                    $s['ret_sayac'][$urunAnahtar]++;

                    if ($s['ret_sayac'][$urunAnahtar] >= 2) {
                        $s['urunler'][$urunAnahtar]['fiyat'] -= intdiv($s['urunler'][$urunAnahtar]['fiyat'], 10);
                        $s['ret_sayac'][$urunAnahtar] = 0;
                    }

                    $s['log'][] = "{$kayitMetni} → Satış yok";
                } else {
                    $s['urunler'][$urunAnahtar]['stok'] -= $satilanMiktar;
                    $s['kasa'] += $odenecek;
                    $s['memnuniyet'] = min(100, $s['memnuniyet'] + 1);
                    $s['ret_sayac'][$urunAnahtar] = 0;
                    $s['seri']++;

                    if ($s['seri'] >= 3) {
                        $s['kasa'] += 10;
                        $s['seri'] = 0;
                    }

                    if ($s['urunler'][$urunAnahtar]['stok'] <= 3 && !$s['zam'][$urunAnahtar]) {
                        $s['urunler'][$urunAnahtar]['fiyat'] += 5;
                        $s['zam'][$urunAnahtar] = true;
                    }

                    $s['log'][] = "{$kayitMetni} → Satış: {$satilanMiktar} adet";
                }
            }
        }

     
        $yeniOlay = olay((int)$s['no'], (int)$s['musteri_sira']);
        if ($yeniOlay === 'elektrik') {
            $s['elektrik'] = 2;
            $s['log'][] = '⚡ Elektrik kesintisi';
        } elseif ($yeniOlay === 'yogunluk') {
            $s['yogunluk'] = true;
            $s['log'][] = '👥 Öğle yoğunluğu';
        } elseif ($yeniOlay === 'tedarik') {
            $seciliUrun = null;
            $maksStokDegeri = -1;
            foreach ($s['urunler'] as $k => $v) {
                if ($v['stok'] > $maksStokDegeri) {
                    $maksStokDegeri = $v['stok'];
                    $seciliUrun = $k;
                }
            }
            if ($seciliUrun !== null) {
                $s['urunler'][$seciliUrun]['stok'] = max(0, $s['urunler'][$seciliUrun]['stok'] - 2);
            }
            $s['log'][] = '📦 Tedarik sorunu';
        } elseif ($yeniOlay === 'bahsis') {
            $s['kasa'] += ($s['memnuniyet'] >= 80) ? 20 : 5;
            $s['log'][] = '😊 Memnun müşteri';
        }

        if ($s['memnuniyet'] <= 0) {
            $s['bitti'] = true;
            $s['kazandi'] = false;
        }

        return $s;
    }

    
    if ($a === 'G') {
        if ($s['gunluk_musteri'] < 5) {
            return $s;
        }

        $tamamlananGun = $s['gun'];
        $s['kasa'] -= 50 + ($tamamlananGun * 10);

        if ($s['gunluk_ret'] === 0) {
            $s['memnuniyet'] = min(100, $s['memnuniyet'] + 3);
        } elseif ($s['gunluk_ret'] >= 2) {
            $s['memnuniyet'] = max(0, $s['memnuniyet'] - 5);
        }

        $s['urunler']['tost']['stok'] -= intdiv($s['urunler']['tost']['stok'], 2);
        $s['urunler']['hamburger']['stok'] -= intdiv($s['urunler']['hamburger']['stok'], 2);

        $s['gunluk_musteri'] = 0;
        $s['gunluk_ret'] = 0;
        $s['seri'] = 0;
        $s['elektrik'] = 0;
        $s['yogunluk'] = false;
        $s['log'][] = "🌙 Gün {$tamamlananGun} kapandı";

        if ($s['kasa'] < 0 || $s['memnuniyet'] <= 0) {
            $s['bitti'] = true;
            $s['kazandi'] = false;
        } elseif ($s['gun'] >= 5) {
            $s['bitti'] = true;
            $s['kazandi'] = ($s['kasa'] >= 1000 && $s['memnuniyet'] >= 60);
        } else {
            $s['gun']++;
        }

        return $s;
    }


    if (str_starts_with($a, 'T-')) {
        $parca = explode('-', $a);
        if (count($parca) === 3) {
            $urunAnahtar = $parca[1];
            $adetIstek = ctype_digit($parca[2]) ? (int)$parca[2] : 0;

            if (!isset($s['urunler'][$urunAnahtar]) || $adetIstek <= 0) {
                return $s;
            }

            $birimTutar = $s['urunler'][$urunAnahtar]['fiyat'] * 2;
            if ($adetIstek >= 5) {
                $birimTutar = intdiv($birimTutar * 80, 100);
            }

            $alinanAdet = $birimTutar > 0 ? min($adetIstek, max(0, intdiv($s['kasa'], $birimTutar))) : 0;
            $s['urunler'][$urunAnahtar]['stok'] += $alinanAdet;
            $s['kasa'] -= $alinanAdet * $birimTutar;
            $s['log'][] = "🚚 {$s['urunler'][$urunAnahtar]['ad']} tedarik: {$alinanAdet} adet";
        }

        return $s;
    }

    return $s;
}