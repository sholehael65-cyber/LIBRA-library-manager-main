<?php

namespace App\Livewire\Loan;

use App\Models\Book;
use App\Models\Loan;
use App\Models\Member;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class LoanIndex extends Component
{
    use WithPagination;

    // Properti form peminjaman
    public $member_id;
    public $book_id;
    public $loan_date;
    public $due_date;

    // Properti pencarian & filter
    public $search = '';
    public $statusFilter = '';

    // Set tanggal otomatis saat halaman pertama kali dibuka
    public function mount()
    {
        $this->loan_date = now()->format('Y-m-d');
        $this->due_date = now()->addDays(7)->format('Y-m-d');
    }

    // Reset halaman pagination saat pencarian berubah
    public function updatedSearch()
    {
        $this->resetPage();
    }

    // Reset halaman pagination saat filter status berubah
    public function updatedStatusFilter()
    {
        $this->resetPage();
    }

    // Proses simpan data peminjaman buku
    public function store()
    {
        $this->validate([
            'member_id' => 'required|exists:members,id',
            'book_id'   => 'required|exists:books,id',
            'loan_date' => 'required|date',
            'due_date'  => 'required|date|after_or_equal:loan_date',
        ], [
            'member_id.required'      => 'Anggota wajib dipilih.',
            'book_id.required'        => 'Buku wajib dipilih.',
            'loan_date.required'      => 'Tanggal pinjam wajib diisi.',
            'due_date.required'       => 'Tanggal jatuh tempo wajib diisi.',
            'due_date.after_or_equal' => 'Jatuh tempo tidak boleh sebelum tanggal pinjam.',
        ]);

        $book = Book::findOrFail($this->book_id);

        if ($book->stock < 1) {
            session()->flash('error', 'Stok buku tidak mencukupi!');
            return;
        }

        DB::transaction(function () use ($book) {
            Loan::create([
                'member_id'   => $this->member_id,
                'book_id'     => $this->book_id,
                'loan_date'   => $this->loan_date,
                'due_date'    => $this->due_date,
                'return_date' => null,
                'status'      => 'dipinjam',
            ]);

            // Kurangi stok buku sebanyak 1
            $book->decrement('stock');
        });

        $this->reset(['member_id', 'book_id']);
        $this->mount();

        session()->flash('message', 'Data peminjaman berhasil ditambahkan.');
    }

    // Proses pengembalian buku
    public function returnBook($id)
    {
        $loan = Loan::with('book')->findOrFail($id);

        if ($loan->status === 'dikembalikan') {
            return;
        }

        DB::transaction(function () use ($loan) {
            $loan->update([
                'return_date' => now()->format('Y-m-d'),
                'status'      => 'dikembalikan',
            ]);

            // Tambah kembali stok buku sebanyak 1
            if ($loan->book) {
                $loan->book->increment('stock');
            }
        });

        session()->flash('message', 'Buku berhasil dikembalikan.');
    }

    // Render data ke tampilan Blade
    public function render()
    {
        $loans = Loan::with(['member', 'book'])
            ->when($this->statusFilter, function ($query) {
                $query->where('status', $this->statusFilter);
            })
            ->when($this->search, function ($query) {
                $query->where(function ($subQuery) {
                    $subQuery->whereHas('member', function ($q) {
                        $q->where('name', 'like', '%' . $this->search . '%');
                    })->orWhereHas('book', function ($q) {
                        $q->where('title', 'like', '%' . $this->search . '%');
                    });
                });
            })
            ->latest()
            ->paginate(10);

        return view('livewire.loan.loan-index', [
            'loans'   => $loans,
            'members' => Member::orderBy('name')->get(),
            'books'   => Book::where('stock', '>', 0)->orderBy('title')->get(),
        ]);
    }
}