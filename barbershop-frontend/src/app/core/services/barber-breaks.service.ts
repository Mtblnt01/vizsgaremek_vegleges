import { Injectable } from '@angular/core';
import { Observable } from 'rxjs';
import { ApiService } from './api.service';

export interface BarberBreak {
  id: number;
  barber_id: number;
  title: string;
  start_at: string;
  end_at: string;
  recurring: boolean;
}

export interface CreateBarberBreakRequest {
  barber_id: number;
  title: string;
  start_at: string;
  end_at: string;
  recurring?: boolean;
}

@Injectable({
  providedIn: 'root'
})
export class BarberBreaksService extends ApiService {

  getByBarber(barberId: number): Observable<BarberBreak[]> {
    return this.get<BarberBreak[]>(`/barbers/${barberId}/breaks`);
  }

  create(data: CreateBarberBreakRequest): Observable<any> {
    return this.post('/barber-breaks', data);
  }

  remove(id: number): Observable<any> {
    return this.delete(`/barber-breaks/${id}`);
  }
}
