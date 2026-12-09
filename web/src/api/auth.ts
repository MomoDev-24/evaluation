import { api } from './client'
import type { CurrentUser, LoginResponse, Resource } from '@/types/api'

export interface Credentials {
  email: string
  password: string
}

export const authApi = {
  async login(credentials: Credentials): Promise<LoginResponse> {
    const { data } = await api.post<LoginResponse>('/login', { ...credentials, device_name: 'web' })
    return data
  },

  async logout(): Promise<void> {
    await api.post('/logout')
  },

  async me(): Promise<CurrentUser> {
    const { data } = await api.get<Resource<CurrentUser>>('/me')
    return data.data
  },
}
