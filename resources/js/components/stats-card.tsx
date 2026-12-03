import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { cn } from '@/lib/utils';
import { type LucideIcon } from 'lucide-react';

interface StatsCardProps {
    title: string;
    value: string | number;
    icon?: LucideIcon;
    description?: string;
    className?: string;
}

export function StatsCard({ title, value, icon: Icon, description, className }: StatsCardProps) {
    return (
        <Card className={cn('gap-0', className)}>
            <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                <CardTitle className="text-muted-foreground text-sm font-medium">{title}</CardTitle>
                {Icon && <Icon className="text-muted-foreground size-4" aria-hidden />}
            </CardHeader>
            <CardContent>
                <div className="text-2xl font-bold tabular-nums">{value}</div>
                {description && <p className="text-muted-foreground mt-1 text-xs">{description}</p>}
            </CardContent>
        </Card>
    );
}
