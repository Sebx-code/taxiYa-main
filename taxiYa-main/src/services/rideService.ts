// taxiYa-main/src/services/rideService.ts
import { httpService } from './httpService';
import { ENDPOINTS } from '../config/api';

interface CalculateFareData {
  vehicle_type: 'standard' | 'comfort' | 'vip' | 'family';
  pickup_lat: number;
  pickup_lng: number;
  destination_lat: number;
  destination_lng: number;
  promo_code?: string;
}

interface CreateRideData {
  pickup_address: string;
  pickup_lat: number;
  pickup_lng: number;
  pickup_details?: string;
  destination_address: string;
  destination_lat: number;
  destination_lng: number;
  destination_details?: string;
  vehicle_type: 'standard' | 'comfort' | 'vip' | 'family';
  passengers?: number;
  luggage?: number;
  payment_method: 'cash' | 'mtn_momo' | 'orange_money' | 'card';
  scheduled_at?: string;
  special_requests?: string[];
  notes?: string;
  promo_code?: string;
}

interface Ride {
  id: number;
  ride_code: string;
  status: string;
  pickup: {
    address: string;
    lat: number;
    lng: number;
  };
  destination: {
    address: string;
    lat: number;
    lng: number;
  };
  fare: {
    total: number;
    breakdown: any;
  };
  driver?: any;
  vehicle?: any;
}

class RideService {
  async calculateFare(data: CalculateFareData) {
    return httpService.post<{
      success: boolean;
      data: {
        distance: number;
        estimated_duration: number;
        base_fare: number;
        distance_fare: number;
        time_fare: number;
        total_fare: number;
        breakdown: any;
      };
    }>(ENDPOINTS.CALCULATE_FARE, data);
  }
  
  async requestRide(data: CreateRideData) {
    return httpService.post<{
      success: boolean;
      message: string;
      data: Ride;
    }>(ENDPOINTS.REQUEST_RIDE, data);
  }
  
  async getActiveRide() {
    return httpService.get<{
      success: boolean;
      data: Ride;
    }>(ENDPOINTS.GET_ACTIVE_RIDE);
  }
  
  async trackRide(rideId: string) {
    return httpService.get<{
      success: boolean;
      data: {
        ride: Ride;
        tracking: any[];
        driver_location: any;
      };
    }>(ENDPOINTS.TRACK_RIDE(rideId));
  }
  
  async cancelRide(rideId: string, reason: string) {
    return httpService.put<{
      success: boolean;
      message: string;
      data: {
        cancellation_fee: number;
        ride: Ride;
      };
    }>(ENDPOINTS.CANCEL_RIDE(rideId), { reason });
  }
  
  async rateRide(rideId: string, rating: number, comment?: string, tags?: string[]) {
    return httpService.post<{
      success: boolean;
      message: string;
      data: any;
    }>(ENDPOINTS.RATE_RIDE(rideId), { rating, comment, tags });
  }
  
  async getRideHistory(filters?: {
    status?: string;
    from_date?: string;
    to_date?: string;
    per_page?: number;
  }) {
    const params = new URLSearchParams(filters as any).toString();
    return httpService.get<{
      success: boolean;
      data: Ride[];
      meta: {
        current_page: number;
        last_page: number;
        total: number;
      };
    }>(`/rides/history?${params}`);
  }
}

export const rideService = new RideService();