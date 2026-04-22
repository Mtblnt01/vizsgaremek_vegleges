import { Component, OnInit } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute, Router, RouterModule } from '@angular/router';
import { BarbersService } from '../../core/services/barbers.service';
import { BookingsService, DayScheduleSlot } from '../../core/services/bookings.service';
import { HairstylesService } from '../../core/services/hairstyles.service';
import { Barber, Hairstyle } from '../../core/models';

interface CalendarDay {
  date: Date;
  day: number;
  isCurrentMonth: boolean;
  isToday: boolean;
  isPast: boolean;
  isSelected: boolean;
}

@Component({
  selector: 'app-booking',
  standalone: true,
  imports: [CommonModule, FormsModule, RouterModule],
  templateUrl: './booking.component.html',
  styleUrls: ['./booking.component.scss']
})
export class BookingComponent implements OnInit {
  // Step management: 1=service, 2=calendar+time, 3=details
  currentStep = 1;

  barber: Barber | null = null;
  hairstyles: Hairstyle[] = [];

  // Step 1: Service selection
  selectedHairstyle: number | null = null;
  selectedPrice: number | null = null;
  durationMin = 30;

  // Step 2: Calendar
  currentMonth: Date = new Date();
  calendarDays: CalendarDay[] = [];
  selectedDate: Date | null = null;
  weekDays = ['H', 'K', 'Sze', 'Cs', 'P', 'Szo', 'V'];

  // Step 3: Time slots
  timeSlots: DayScheduleSlot[] = [];
  selectedSlot: DayScheduleSlot | null = null;
  loadingSlots = false;

  // Step 4: Customer details
  customerName = '';
  customerEmail = '';
  customerPhone = '';
  note = '';

  // General state
  loading = false;
  loadingBarber = true;
  errorMessage = '';
  errors: any = {};

  constructor(
    private route: ActivatedRoute,
    private router: Router,
    private barbersService: BarbersService,
    private bookingsService: BookingsService,
    private hairstylesService: HairstylesService
  ) {}

  ngOnInit(): void {
    const barberId = Number(this.route.snapshot.paramMap.get('barberId'));

    this.barbersService.getById(barberId).subscribe({
      next: (barber) => {
        this.barber = barber;
        this.loadingBarber = false;
      },
      error: () => {
        this.loadingBarber = false;
        this.errorMessage = 'Borbély nem található.';
      }
    });

    this.hairstylesService.getAll().subscribe({
      next: (styles) => this.hairstyles = styles
    });

    this.buildCalendar();
  }

  // --- Step navigation ---
  goToStep(step: number): void {
    if (step <= this.currentStep) {
      this.currentStep = step;
      if (step < 2) {
        this.selectedSlot = null;
        this.timeSlots = [];
        this.selectedDate = null;
      }
      if (step === 2) {
        this.selectedSlot = null;
      }
    }
  }

  nextStep(): void {
    this.currentStep++;
  }

  // --- Step 1: Service ---
  onHairstyleChange(): void {
    if (this.selectedHairstyle) {
      const style = this.hairstyles.find(h => h.id === this.selectedHairstyle);
      if (style) {
        this.durationMin = style.duration_min;
        this.selectedPrice = style.price;
      }
    } else {
      this.durationMin = 30;
      this.selectedPrice = null;
    }
  }

  selectService(): void {
    if (this.selectedHairstyle) {
      this.onHairstyleChange();
      this.nextStep();
    }
  }

  // --- Step 2: Calendar ---
  get currentMonthLabel(): string {
    return this.currentMonth.toLocaleDateString('hu-HU', { year: 'numeric', month: 'long' });
  }

  buildCalendar(): void {
    const year = this.currentMonth.getFullYear();
    const month = this.currentMonth.getMonth();
    const firstDay = new Date(year, month, 1);
    const lastDay = new Date(year, month + 1, 0);
    const today = new Date();
    today.setHours(0, 0, 0, 0);

    this.calendarDays = [];

    // Monday-based week: getDay() returns 0=Sun, we want Mon=0
    let startDow = firstDay.getDay() - 1;
    if (startDow < 0) startDow = 6;

    // Previous month padding
    const prevLast = new Date(year, month, 0);
    for (let i = startDow - 1; i >= 0; i--) {
      const d = new Date(year, month, -i);
      this.calendarDays.push({
        date: d,
        day: d.getDate(),
        isCurrentMonth: false,
        isToday: false,
        isPast: d < today,
        isSelected: false,
      });
    }

    // Current month days
    for (let d = 1; d <= lastDay.getDate(); d++) {
      const date = new Date(year, month, d);
      date.setHours(0, 0, 0, 0);
      const isSunday = date.getDay() === 0;
      this.calendarDays.push({
        date,
        day: d,
        isCurrentMonth: true,
        isToday: date.getTime() === today.getTime(),
        isPast: date < today || isSunday,
        isSelected: this.selectedDate ? date.getTime() === this.selectedDate.getTime() : false,
      });
    }

    // Next month padding to fill the grid (6 rows)
    const remaining = 42 - this.calendarDays.length;
    for (let d = 1; d <= remaining; d++) {
      const date = new Date(year, month + 1, d);
      this.calendarDays.push({
        date,
        day: d,
        isCurrentMonth: false,
        isToday: false,
        isPast: false,
        isSelected: false,
      });
    }
  }

  prevMonth(): void {
    const today = new Date();
    const currentMonthStart = new Date(today.getFullYear(), today.getMonth(), 1);
    const prevMonthStart = new Date(this.currentMonth.getFullYear(), this.currentMonth.getMonth() - 1, 1);
    if (prevMonthStart >= currentMonthStart) {
      this.currentMonth = prevMonthStart;
      this.buildCalendar();
    }
  }

  nextMonth(): void {
    // Allow up to 2 months ahead
    const maxMonth = new Date();
    maxMonth.setMonth(maxMonth.getMonth() + 2);
    const nextMonthStart = new Date(this.currentMonth.getFullYear(), this.currentMonth.getMonth() + 1, 1);
    if (nextMonthStart <= maxMonth) {
      this.currentMonth = nextMonthStart;
      this.buildCalendar();
    }
  }

  selectDay(day: CalendarDay): void {
    if (day.isPast || !day.isCurrentMonth) return;

    this.selectedDate = day.date;
    this.selectedSlot = null;
    this.buildCalendar();
    this.loadTimeSlots();
  }

  // --- Step 3: Time slots ---
  loadTimeSlots(): void {
    if (!this.barber || !this.selectedDate) return;

    this.loadingSlots = true;
    this.timeSlots = [];

    const dateStr = this.formatDate(this.selectedDate);

    this.bookingsService.getDaySchedule(this.barber.id, dateStr, this.durationMin).subscribe({
      next: (res) => {
        this.timeSlots = res.slots;
        this.loadingSlots = false;
      },
      error: () => {
        this.loadingSlots = false;
        this.errorMessage = 'Nem sikerült betölteni az időpontokat.';
      }
    });
  }

  selectTimeSlot(slot: DayScheduleSlot): void {
    if (slot.status !== 'available') return;
    this.selectedSlot = slot;
  }

  confirmTimeSlot(): void {
    if (this.selectedSlot) {
      this.nextStep();
    }
  }

  // --- Step 3: Submit ---
  onSubmit(): void {
    if (!this.barber || !this.selectedSlot) return;

    this.loading = true;
    this.errorMessage = '';
    this.errors = {};

    let formattedStartAt = this.selectedSlot.datetime;
    // Ensure it has seconds
    if (formattedStartAt && !formattedStartAt.match(/\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}/)) {
      formattedStartAt = formattedStartAt + ':00';
    }

    this.bookingsService.create({
      barber_id: this.barber.id,
      customer_name: this.customerName,
      customer_email: this.customerEmail,
      customer_phone: this.customerPhone,
      start_at: formattedStartAt,
      duration_min: this.durationMin,
      note: this.note || undefined
    }).subscribe({
      next: (res) => {
        this.loading = false;
        this.router.navigate(['/booking-success'], {
          state: { booking: res.booking, barber: this.barber }
        });
      },
      error: (err) => {
        this.loading = false;
        this.errorMessage = err.error?.message || 'Foglalás sikertelen.';
        this.errors = err.error?.errors || {};
      }
    });
  }

  // --- Helpers ---
  getSelectedServiceName(): string {
    if (!this.selectedHairstyle) return '';
    const style = this.hairstyles.find(h => h.id === this.selectedHairstyle);
    return style ? style.name : '';
  }

  getSelectedDateLabel(): string {
    if (!this.selectedDate) return '';
    return this.selectedDate.toLocaleDateString('hu-HU', {
      year: 'numeric', month: 'long', day: 'numeric', weekday: 'long'
    });
  }

  private formatDate(date: Date): string {
    const y = date.getFullYear();
    const m = String(date.getMonth() + 1).padStart(2, '0');
    const d = String(date.getDate()).padStart(2, '0');
    return `${y}-${m}-${d}`;
  }
}
