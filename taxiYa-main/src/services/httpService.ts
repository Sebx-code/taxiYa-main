// taxiYa-main/src/services/httpService.ts
import { API_CONFIG } from '../config/api';

interface RequestOptions extends RequestInit {
  skipAuth?: boolean;
}

class HttpService {
  private baseURL: string;
  
  constructor() {
    this.baseURL = `${API_CONFIG.BASE_URL}${API_CONFIG.API_PREFIX}`;
  }
  
  private getHeaders(skipAuth: boolean = false): HeadersInit {
    const headers: HeadersInit = { ...API_CONFIG.HEADERS };
    
    if (!skipAuth) {
      const token = localStorage.getItem('token');
      if (token) {
        headers['Authorization'] = `Bearer ${token}`;
      }
    }
    
    return headers;
  }
  
  private async handleResponse<T>(response: Response): Promise<T> {
    if (!response.ok) {
      if (response.status === 401) {
        // Token expiré, rediriger vers login
        localStorage.removeItem('token');
        window.location.href = '/login';
        throw new Error('Session expirée');
      }
      
      const error = await response.json().catch(() => ({
        message: 'Une erreur est survenue'
      }));
      
      throw new Error(error.message || 'Erreur serveur');
    }
    
    return response.json();
  }
  
  async get<T>(url: string, options: RequestOptions = {}): Promise<T> {
    const response = await fetch(`${this.baseURL}${url}`, {
      method: 'GET',
      headers: this.getHeaders(options.skipAuth),
      ...options,
    });
    
    return this.handleResponse<T>(response);
  }
  
  async post<T>(url: string, data?: any, options: RequestOptions = {}): Promise<T> {
    const response = await fetch(`${this.baseURL}${url}`, {
      method: 'POST',
      headers: this.getHeaders(options.skipAuth),
      body: JSON.stringify(data),
      ...options,
    });
    
    return this.handleResponse<T>(response);
  }
  
  async put<T>(url: string, data?: any, options: RequestOptions = {}): Promise<T> {
    const response = await fetch(`${this.baseURL}${url}`, {
      method: 'PUT',
      headers: this.getHeaders(options.skipAuth),
      body: JSON.stringify(data),
      ...options,
    });
    
    return this.handleResponse<T>(response);
  }
  
  async delete<T>(url: string, options: RequestOptions = {}): Promise<T> {
    const response = await fetch(`${this.baseURL}${url}`, {
      method: 'DELETE',
      headers: this.getHeaders(options.skipAuth),
      ...options,
    });
    
    return this.handleResponse<T>(response);
  }
}

export const httpService = new HttpService();