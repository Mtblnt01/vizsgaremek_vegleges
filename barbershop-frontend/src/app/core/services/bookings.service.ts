import { Injectable } from '@angular/core';
import { Observable } from 'rxjs';
import { Booking, BookingRequest } from '../models';
import { ApiService } from './api.service';

export interface DayScheduleSlot {
  time: string;
  datetime: string;
  status: 'available' | 'booked' | 'break' | 'past';
}

export interface DayScheduleResponse {
  barber_id: number;
  date: string;
  duration: number;
  slots: DayScheduleSlot[];
}

export interface SosSlot {
  barber_id: number;
  barber_name: string;
  barber_photo: string | null;
  barber_specialization: string | null;
  datetime: string;
  date: string;
  time: string;
  duration_min: number;
}

export interface SosSlotsResponse {
  duration: number;
  slots: SosSlot[];
}

@Injectable({
  providedIn: 'root'
})
export class BookingsService extends ApiService {

  getAll(): Observable<Booking[]> {
    return this.get<Booking[]>('/bookings');
  }

  getById(id: number): Observable<Booking> {
    return this.get<Booking>(`/bookings/${id}`);
  }

  create(data: BookingRequest): Observable<any> {
    return this.post('/bookings', data);
  }

  update(id: number, data: Partial<Booking>): Observable<Booking> {
    return this.put<Booking>(`/bookings/${id}`, data);
  }

  remove(id: number): Observable<any> {
    return this.delete(`/bookings/${id}`);
  }

  getAvailability(barberId: number, dateFrom: string, dateTo: string): Observable<any> {
    return this.get('/availability', { barberId, dateFrom, dateTo });
  }

  getDaySchedule(barberId: number, date: string, duration: number): Observable<DayScheduleResponse> {
    return this.get<DayScheduleResponse>('/day-schedule', { barberId, date, duration });
  }

  getSosSlots(duration?: number, count?: number): Observable<SosSlotsResponse> {
    const params: any = {};
    if (duration) params.duration = duration;
    if (count) params.count = count;
    return this.get<SosSlotsResponse>('/sos-slots', params);
  }
}
