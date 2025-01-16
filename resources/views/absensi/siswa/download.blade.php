@php
    use Carbon\Carbon;
@endphp

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <style>
        * {
            margin: 0px 0px;
            padding: 0px 0px;
            font-family: Arial, Helvetica, sans-serif;
        }

        .page-break {
            page-break-after: always;
        }

        body {
            padding: 24px 24px;
        }

        /* header {
            min-height: calc(100% - 24px - 24px);
            width: calc(100% - 24px - 24px);
            padding: 24px 24px;
        } */

        header h1:first-child {
            font-size: 4rem;
            text-align: center;
        }

        header h1:nth-child(2) {
            text-align: center;
        }

        header h1:last-child {
            font-size: 3rem;
            text-align: center;
        }

        header table {
            margin-top: 48px;
            margin-bottom: 48px;
            margin-left: auto;
            margin-right: auto;
            border-collapse: collapse;
        }

        header table tr td {
            padding: 8px 8px;
        }

        /* section {
            min-height: calc(100% - 24px - 24px);
            width: calc(100% - 24px - 24px);
            padding: 24px 24px;
        } */

        section table {
            border-collapse: collapse;
            width: 100%;
            margin-top: 16px;
        }

        section table tr th {
            padding: 8px 8px;
        }

        section table tr th:first-child {
            width: 30%;
        }

        section table tr th:nth-child(2) {
            width: 20%;
        }

        section table tr th:nth-child(4) {
            width: 12%;
        }

        section table tr td {
            padding: 8px 8px;
        }

        section div h1 {
            margin-bottom: 16px;
        }

        section div a {
            text-decoration: none;
            font-weight: bold;
            color: #0d6efd;
            border: 2.5px solid #0d6efd;
            padding: 8px 16px;
            border-radius: 8px;
        }
    </style>
</head>
<body>
<header>
        <h1>Absensi Siswa</h1>
        <h1>{{ $startDate }} - {{ $endDate }}</h1>
        <table border>
            <tbody>
                <tr>
                    <td>Kelas</td>
                    <td>:</td>
                    <td>{{ $kelasData['nama'] }}</td>
                </tr>
                <tr>
                    <td>Program Keahlian</td>
                    <td>:</td>
                    <td>{{ $kelasData['program_keahlians']['name'] }} ({{ $kelasData['program_keahlians']['alias'] }})</td>
                </tr>
                <tr>
                    <td>Wali Kelas</td>
                    <td>:</td>
                    <td>{{ data_get($kelasData, 'users.name', '-') }}</td>
                </tr>
            </tbody>
        </table>
        <h1>SMK Negeri 1 Marisa</h1>
    </header>
    @foreach ($groupedData as $date => $jamPembelajarans)
        @foreach ($jamPembelajarans as $jamPembelajaran => $items)
            <div class="page-break"></div>
            <section>
                <div>
                    <h1>{{ $date }}  - Jam Pembelajaran {{ $jamPembelajaran }}</h1>
                    <a href="{{ env('APP_URL') }}/storage/activity-photos/absensi-siswa/{{ $items[0]['foto_kegiatan'] }}">Lihat Foto</a>
                </div>
                <table border>
                    <thead>
                        <tr>
                            <th>Hari / Tanggal</th>
                            <th>Jam Pembelajaran</th>
                            <th>Nama</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($items as $item)
                            <tr>
                                <td>{{ Carbon::parse($item['hari_tanggal'])->translatedFormat('l, d F Y') }}</td>
                                <td>{{ $item['jam_pembelajaran'] }}</td>
                                <td>{{ $item['siswas']['nama'] }}</td>
                                <td>{{ $item['keterangan'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>
        @endforeach
    @endforeach
</body>
</html>