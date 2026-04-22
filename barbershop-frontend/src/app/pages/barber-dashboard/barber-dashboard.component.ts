import { Component, OnInit } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { RouterModule } from '@angular/router';
import { BarberBookingsService } from '../../core/services/barber-bookings.service';
import { BarberBreak } from '../../core/services/barber-breaks.service';
import { Barber, Booking } from '../../core/models';

@Component({
  selector: 'app-barber-dashboard',
  standalone: true,
  imports: [CommonModule, FormsModule, RouterModule],
  templateUrl: './barber-dashboard.component.html',
  styleUrls: ['./barber-dashboard.component.scss']
})
export class BarberDashboardComponent implements OnInit {
  barber: Barber | null = null;
  bookings: Booking[] = [];
  breaks: BarberBreak[] = [];
  loading = true;
  errorMessage = '';
  activeTab: 'bookings' | 'breaks' = 'bookings';

  // Booking edit
  editingBookingId: number | null = null;
  editStatus = '';

  // Break form
  showBreakForm = false;
  editingBreakId: number | null = null;
  breakForm = {
    title: '',
    start_at: '',
    end_at: '',
    recurring: false
  };

  // Success/error messages
  successMessage = '';

  constructor(private barberService: BarberBookingsService) {}

  ngOnInit(): void {
    this.barberService.getMyBarberProfile().subscribe({
      next: (barber) => {
        this.barber = barber;
        this.loadBookings();
        this.loadBreaks();
      },
      error: (err) => {
        this.loading = false;
        this.errorMessage = err.error?.message || 'Nincs hozzárendelt borbély profil.';
      }
    });
  }

  loadBookings(): void {
    this.barberService.getMyBookings().subscribe({
      next: (bookings) => {
        this.bookings = bookings;
        this.loading = false;
      },
      error: () => {
        this.loading = false;
      }
    });
  }

  loadBreaks(): void {
    this.barberService.getMyBreaks().subscribe({
      next: (breaks) => {
        this.breaks = breaks;
      }
    });
  }

  // ---- Booking actions ----

  startEditBooking(booking: Booking): void {
    this.editingBookingId = booking.id;
    this.editStatus = booking.status;
  }

  cancelEditBooking(): void {
    this.editingBookingId = null;
    this.editStatus = '';
  }

  saveBookingStatus(booking: Booking): void {
    this.barberService.updateBooking(booking.id, { status: this.editStatus as any }).subscribe({
      next: () => {
        this.showSuccess('Foglalás státusza frissítve.');
        this.editingBookingId = null;
        this.loadBookings();
      },
      error: () => {
        this.showSuccess('Hiba történt a mentés során.');
      }
    });
  }

  cancelBooking(id: number): void {
    if (confirm('Biztosan lemondod ezt a foglalást?')) {
      this.barberService.cancelBooking(id).subscribe({
        next: () => {
          this.showSuccess('Foglalás lemondva.');
          this.loadBookings();
        }
      });
    }
  }

  // ---- Break actions ----

  openBreakForm(): void {
    this.editingBreakId = null;
    this.breakForm = { title: '', start_at: '', end_at: '', recurring: false };
    this.showBreakForm = true;
  }

  editBreak(brk: BarberBreak): void {
    this.editingBreakId = brk.id;
    this.breakForm = {
      title: brk.title,
      start_at: this.toDatetimeLocal(brk.start_at),
      end_at: this.toDatetimeLocal(brk.end_at),
      recurring: brk.recurring
    };
    this.showBreakForm = true;
  }

  cancelBreakForm(): void {
    this.showBreakForm = false;
    this.editingBreakId = null;
  }

  saveBreak(): void {
    const data = {
      barber_id: this.barber!.id,
      title: this.breakForm.title,
      start_at: this.breakForm.start_at,
      end_at: this.breakForm.end_at,
      recurring: this.breakForm.recurring
    };

    if (this.editingBreakId) {
      this.barberService.updateBreak(this.editingBreakId, data).subscribe({
        next: () => {
          this.showSuccess('Szünet frissítve.');
          this.showBreakForm = false;
          this.editingBreakId = null;
          this.loadBreaks();
        }
      });
    } else {
      this.barberService.createBreak(data).subscribe({
        next: () => {
          this.showSuccess('Szünet létrehozva.');
          this.showBreakForm = false;
          this.loadBreaks();
        }
      });
    }
  }

  deleteBreak(id: number): void {
    if (confirm('Biztosan törlöd ezt a szünetet?')) {
      this.barberService.deleteBreak(id).subscribe({
        next: () => {
          this.showSuccess('Szünet törölve.');
          this.loadBreaks();
        }
      });
    }
  }

  // ---- Helpers ----

  showSuccess(msg: string): void {
    this.successMessage = msg;
    setTimeout(() => this.successMessage = '', 3000);
  }

  toDatetimeLocal(dateStr: string): string {
    if (!dateStr) return '';
    const d = new Date(dateStr);
    const pad = (n: number) => n.toString().padStart(2, '0');
    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
  }

  getStatusBadgeClass(status: string): string {
    switch (status) {
      case 'confirmed': return 'bg-success';
      case 'pending': return 'bg-warning text-dark';
      case 'completed': return 'bg-info';
      case 'cancelled': return 'bg-danger';
      default: return 'bg-secondary';
    }
  }

  getStatusLabel(status: string): string {
    switch (status) {
      case 'confirmed': return 'Megerősített';
      case 'pending': return 'Függőben';
      case 'completed': return 'Teljesített';
      case 'cancelled': return 'Lemondott';
      default: return status;
    }
  }

  get upcomingBookings(): Booking[] {
    const now = new Date();
    return this.bookings.filter(b => new Date(b.start_at) >= now && b.status !== 'cancelled');
  }

  get pastBookings(): Booking[] {
    const now = new Date();
    return this.bookings.filter(b => new Date(b.start_at) < now || b.status === 'cancelled');
  }
}
