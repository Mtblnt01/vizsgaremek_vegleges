import { Component, OnInit } from '@angular/core';
import { CommonModule } from '@angular/common';
import { Router, RouterOutlet, NavigationEnd } from '@angular/router';
import { filter } from 'rxjs';
import { NavbarComponent } from './shared/components/navbar/navbar.component';
import { FooterComponent } from './shared/components/footer/footer.component';
import { AuthService } from './core/services/auth.service';

@Component({
  selector: 'app-root',
  standalone: true,
  imports: [CommonModule, RouterOutlet, NavbarComponent, FooterComponent],
  templateUrl: './app.component.html',
  styleUrl: './app.component.scss'
})
export class AppComponent implements OnInit {
  title = 'barbershop-frontend';
  showLayout = true;

  private authRoutes = ['/login', '/register', '/forgot-password', '/reset-password', '/verify-email'];

  constructor(
    private authService: AuthService,
    private router: Router
  ) {
    this.router.events.pipe(
      filter(event => event instanceof NavigationEnd)
    ).subscribe((event: any) => {
      this.showLayout = !this.authRoutes.some(route => event.urlAfterRedirects.startsWith(route));
    });
  }

  ngOnInit(): void {
    this.authService.me().subscribe({
      next: (user) => {
        if (user && user.role === 'barber') {
          const url = this.router.url;
          if (!url.startsWith('/barber-dashboard')) {
            this.router.navigate(['/barber-dashboard']);
          }
        }
      },
      error: () => {}
    });
  }
}
