<div class="p-6 max-w-7xl mx-auto">
    <h1 class="text-2xl font-bold mb-6">Manajemen Peminjaman Buku</h1>

    <!-- Notifikasi Sukses / Error -->
    @if (session()->has('message'))
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
            {{ session('message') }}
        </div>
    @endif

    @if (session()->has('error'))
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
            {{ session('error') }}
        </div>
    @endif

    <!-- Form Peminjaman Baru -->
    <div class="bg-white p-6 rounded-lg shadow mb-8 border">
        <h2 class="text-lg font-semibold mb-4">Catat Peminjaman Baru</h2>
        <form wire:submit.prevent="store" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
            <!-- Pilih Anggota -->
            <div>
                <label class="block text-sm font-medium mb-1">Anggota</label>
                <select wire:model="member_id" class="w-full border rounded p-2">
                    <option value="">-- Pilih Anggota --</option>
                    @foreach($members as $member)
                        <option value="{{ $member->id }}">{{ $member->name }}</option>
                    @endforeach
                </select>
                @error('member_id') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
            </div>

            <!-- Pilih Buku -->
            <div>
                <label class="block text-sm font-medium mb-1">Buku (Stok Tersedia)</label>
                <select wire:model="book_id" class="w-full border rounded p-2">
                    <option value="">-- Pilih Buku --</option>
                    @foreach($books as $book)
                        <option value="{{ $book->id }}">{{ $book->title }} (Stok: {{ $book->stock }})</option>
                    @endforeach
                </select>
                @error('book_id') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
            </div>

            <!-- Tanggal Pinjam -->
            <div>
                <label class="block text-sm font-medium mb-1">Tanggal Pinjam</label>
                <input type="date" wire:model="loan_date" class="w-full border rounded p-2">
                @error('loan_date') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
            </div>

            <!-- Tanggal Jatuh Tempo -->
            <div>
                <label class="block text-sm font-medium mb-1">Jatuh Tempo</label>
                <input type="date" wire:model="due_date" class="w-full border rounded p-2">
                @error('due_date') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
            </div>

            <!-- Tombol Simpan -->
            <div>
                <button type="submit" class="w-full bg-blue-600 text-white font-semibold py-2 px-4 rounded hover:bg-blue-700">
                    + Pinjam Buku
                </button>
            </div>
        </form>
    </div>

    <!-- Filter & Pencarian -->
    <div class="flex flex-col md:flex-row justify-between gap-4 mb-4">
        <input type="text" wire:model.live="search" placeholder="Cari nama anggota atau judul buku..." class="border rounded p-2 w-full md:w-1/3">
        
        <select wire:model.live="statusFilter" class="border rounded p-2 w-full md:w-1/4">
            <option value="">Semua Status</option>
            <option value="dipinjam">Dipinjam</option>
            <option value="dikembalikan">Dikembalikan</option>
        </select>
    </div>

    <!-- Tabel Data Peminjaman -->
    <div class="bg-white rounded-lg shadow overflow-x-auto border">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-gray-100 border-b text-sm">
                    <th class="p-3">ID</th>
                    <th class="p-3">Anggota</th>
                    <th class="p-3">Buku</th>
                    <th class="p-3">Tgl Pinjam</th>
                    <th class="p-3">Jatuh Tempo</th>
                    <th class="p-3">Tgl Kembali</th>
                    <th class="p-3">Status</th>
                    <th class="p-3">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($loans as $loan)
                    <tr class="border-b hover:bg-gray-50 text-sm">
                        <td class="p-3 font-medium">#{{ $loan->id }}</td>
                        <td class="p-3">{{ $loan->member->name ?? '-' }}</td>
                        <td class="p-3">{{ $loan->book->title ?? '-' }}</td>
                        <td class="p-3">{{ $loan->loan_date }}</td>
                        <td class="p-3">{{ $loan->due_date }}</td>
                        <td class="p-3">{{ $loan->return_date ?? '-' }}</td>
                        <td class="p-3">
                            @if($loan->status === 'dipinjam')
                                <span class="bg-yellow-100 text-yellow-800 px-2 py-1 rounded text-xs font-semibold">Dipinjam</span>
                            @else
                                <span class="bg-green-100 text-green-800 px-2 py-1 rounded text-xs font-semibold">Dikembalikan</span>
                            @endif
                        </td>
                        <td class="p-3">
                            @if($loan->status === 'dipinjam')
                                <button wire:click="returnBook({{ $loan->id }})" 
                                        wire:confirm="Yakin buku ini sudah dikembalikan?"
                                        class="bg-emerald-600 text-white px-3 py-1 rounded text-xs hover:bg-emerald-700">
                                    Kembalikan
                                </button>
                            @else
                                <span class="text-gray-400 text-xs">Selesai</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="p-4 text-center text-gray-500">Belum ada data peminjaman.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div class="mt-4">
        {{ $loans->links() }}
    </div>
</div>