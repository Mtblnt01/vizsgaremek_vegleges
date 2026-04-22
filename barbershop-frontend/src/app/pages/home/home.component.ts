import { Component, OnInit } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule, Router } from '@angular/router';
import { FormsModule } from '@angular/forms';
import { BarbersService } from '../../core/services/barbers.service';
import { BookingsService, SosSlot } from '../../core/services/bookings.service';
import { AuthService } from '../../core/services/auth.service';
import { Barber } from '../../core/models';

@Component({
  selector: 'app-home',
  standalone: true,
  imports: [CommonModule, RouterModule, FormsModule],
  templateUrl: './home.component.html',
  styleUrls: ['./home.component.scss']
})
export class HomeComponent implements OnInit {
  barbers: Barber[] = [];
  nextSlots: { [barberId: number]: string } = {};
  loading = true;

  // SOS foglalás
  showSosModal = false;
  sosLoading = false;
  sosSlots: SosSlot[] = [];
  sosError = '';
  sosBooking = false;

  // SOS form (ha nincs bejelentkezve)
  sosSelectedSlot: SosSlot | null = null;
  sosShowForm = false;
  sosForm = {
    customer_name: '',
    customer_email: '',
    customer_phone: ''
  };

  constructor(
    private barbersService: BarbersService,
    private bookingsService: BookingsService,
    public authService: AuthService,
    private router: Router
  ) {}

  ngOnInit(): void {
    this.barbersService.getAll().subscribe({
      next: (barbers) => {
        this.barbers = barbers;
        this.loading = false;
        barbers.forEach(b => {
          this.barbersService.getNextSlot(b.id).subscribe({
            next: (res) => {
              this.nextSlots[b.id] = res.next_slot;
            }
          });
        });
      },
      error: () => {
        this.loading = false;
      }
    });
  }

  openSosModal(): void {
    this.showSosModal = true;
    this.sosLoading = true;
    this.sosSlots = [];
    this.sosError = '';
    this.sosSelectedSlot = null;
    this.sosShowForm = false;
    this.sosBooking = false;

    this.bookingsService.getSosSlots(30, 4).subscribe({
      next: (res) => {
        this.sosSlots = res.slots;
        this.sosLoading = false;
        if (res.slots.length === 0) {
          this.sosError = 'Sajnos nincs szabad időpont a következő 2 napban.';
        }
      },
      error: () => {
        this.sosLoading = false;
        this.sosError = 'Hiba történt az időpontok lekérésekor.';
      }
    });
  }

  closeSosModal(): void {
    this.showSosModal = false;
  }

  acceptSosSlot(slot: SosSlot): void {
    this.sosSelectedSlot = slot;
    this.sosShowForm = true;
    this.sosError = '';

    // Ha be van jelentkezve, előre kitöltjük a nevet és emailt
    if (this.authService.isLoggedIn && this.authService.currentUser) {
      this.sosForm.customer_name = this.authService.currentUser.name;
      this.sosForm.customer_email = this.authService.currentUser.email;
    }
  }

  submitSosForm(): void {
    if (!this.sosSelectedSlot) return;
    if (!this.sosForm.customer_name || !this.sosForm.customer_email || !this.sosForm.customer_phone) {
      this.sosError = 'Kérlek töltsd ki az összes mezőt!';
      return;
    }
    this.submitSosBooking(this.sosSelectedSlot, this.sosForm);
  }

  private submitSosBooking(slot: SosSlot, customer: { customer_name: string; customer_email: string; customer_phone: string }): void {
    this.sosBooking = true;
    this.sosError = '';

    this.bookingsService.create({
      barber_id: slot.barber_id,
      customer_name: customer.customer_name,
      customer_email: customer.customer_email,
      customer_phone: customer.customer_phone,
      start_at: slot.datetime,
      duration_min: slot.duration_min,
      note: 'SOS foglalás'
    }).subscribe({
      next: (res) => {
        this.showSosModal = false;
        this.router.navigate(['/booking-success'], {
          state: {
            booking: res.booking,
            barber: res.booking?.barber || {
              id: slot.barber_id,
              name: slot.barber_name,
              photo_url: slot.barber_photo,
              specialization: slot.barber_specialization
            }
          }
        });
      },
      error: (err) => {
        this.sosBooking = false;
        this.sosError = err?.error?.message || 'Hiba történt a foglalás során. Próbáld újra!';
      }
    });
  }

  formatSosDate(datetime: string): string {
    const d = new Date(datetime);
    const days = ['Vasárnap', 'Hétfő', 'Kedd', 'Szerda', 'Csütörtök', 'Péntek', 'Szombat'];
    const months = ['jan.', 'feb.', 'már.', 'ápr.', 'máj.', 'jún.', 'júl.', 'aug.', 'szep.', 'okt.', 'nov.', 'dec.'];
    return `${days[d.getDay()]}, ${months[d.getMonth()]} ${d.getDate()}.`;
  }
}
