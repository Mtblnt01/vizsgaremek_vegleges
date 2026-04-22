import { Injectable } from '@angular/core';
import { Observable } from 'rxjs';
import { Barber, Booking } from '../models';
import { ApiService } from './api.service';
import { BarberBreak, CreateBarberBreakRequest } from './barber-breaks.service';

@Injectable({
  providedIn: 'root'
})
export class BarberBookingsService extends ApiService {

  getMyBarberProfile(): Observable<Barber> {
    return this.get<Barber>('/barber/me');
  }

  getMyBookings(): Observable<Booking[]> {
    return this.get<Booking[]>('/barber/bookings');
  }

  updateBooking(id: number, data: Partial<Booking>): Observable<any> {
    return this.put(`/barber/bookings/${id}`, data);
  }

  cancelBooking(id: number): Observable<any> {
    return this.delete(`/barber/bookings/${id}`);
  }

  // Break management for own barber
  getMyBreaks(): Observable<BarberBreak[]> {
    return this.get<BarberBreak[]>('/barber/breaks');
  }

  createBreak(data: CreateBarberBreakRequest): Observable<any> {
    return this.post('/barber-breaks', data);
  }

  updateBreak(id: number, data: Partial<BarberBreak>): Observable<any> {
    return this.put(`/barber-breaks/${id}`, data);
  }

  deleteBreak(id: number): Observable<any> {
    return this.delete(`/barber-breaks/${id}`);
  }
}
