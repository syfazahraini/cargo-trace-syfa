<?php

return [
    // Status pengiriman
    'CREATED' => 'Dibuat', 'BOOKED' => 'Dipesan', 'PICKED_UP' => 'Sudah diambil', 'IN_TRANSIT' => 'Dalam perjalanan',
    'DELIVERED' => 'Terkirim', 'CANCELLED' => 'Dibatalkan',
    // Moda transportasi
    'SEA' => 'Laut', 'AIR' => 'Udara', 'LAND' => 'Darat',
    // Tingkat keparahan
    'LOW' => 'Rendah', 'MEDIUM' => 'Sedang', 'HIGH' => 'Tinggi',
    // Status kendala
    'OPEN' => 'Terbuka', 'INVESTIGATING' => 'Diselidiki', 'RESOLVED' => 'Selesai',
    // Jenis kendala
    'CUSTOMS_HOLD' => 'Tertahan di bea cukai', 'WEATHER_DELAY' => 'Terlambat karena cuaca', 'PORT_CONGESTION' => 'Pelabuhan padat',
    'DAMAGED' => 'Barang rusak', 'MISROUTED' => 'Salah rute', 'DOCUMENTATION_ISSUE' => 'Masalah dokumen',
    // Milestone pelacakan
    'LOCATION_UPDATE' => 'Pembaruan lokasi', 'DEPARTED_PORT' => 'Berangkat dari pelabuhan', 'ARRIVED_PORT' => 'Tiba di pelabuhan',
    'CUSTOMS_CLEARED' => 'Lolos bea cukai',
    // Lencana keterlambatan
    'DELAYED' => 'Terlambat', 'ON_TIME' => 'Tepat waktu',
    // Peran
    'admin' => 'Administrator', 'operator' => 'Operator', 'customer' => 'Pelanggan',
    // Jenis lokasi
    'PORT' => 'Pelabuhan', 'AIRPORT' => 'Bandara', 'WAREHOUSE' => 'Gudang', 'CITY' => 'Kota',
    // Jenis notifikasi
    'STATUS' => 'Pembaruan status', 'DELAY' => 'Keterlambatan', 'DELAY_ALERT' => 'Peringatan keterlambatan', 'EXCEPTION' => 'Kendala',
    'PENDING' => 'Menunggu',
    'ACCEPTED' => 'Diterima',
    'REJECTED' => 'Ditolak',
    'REQUEST' => 'Permintaan',
    'PROCESSING' => 'Diproses',
    'AWAITING_DEPARTURE' => 'Belum berangkat', 'DEPARTED' => 'Sudah berangkat', 'ARRIVED_TRANSIT' => 'Tiba di titik transit', 'ARRIVED_DESTINATION' => 'Sudah sampai di tujuan',
    'AT_AIRPORT' => 'Berada di bandara', 'AT_SORTING_CENTER' => 'Di pusat penyortiran', 'EN_ROUTE' => 'Barang sedang di jalan',
    'HELD' => 'Berhenti karena kendala', 'OUT_FOR_DELIVERY' => 'Sedang pengantaran',
];
