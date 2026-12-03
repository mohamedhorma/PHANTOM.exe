import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { type Appearance, useAppearance } from '@/hooks/use-appearance';
import { useTrans } from '@/hooks/use-trans';
import { type LucideIcon, Monitor, Moon, Sun } from 'lucide-react';
import { HTMLAttributes } from 'react';

const options: { value: Appearance; icon: LucideIcon; label: string }[] = [
    { value: 'light', icon: Sun, label: 'header.lightMode' },
    { value: 'dark', icon: Moon, label: 'header.darkMode' },
    { value: 'system', icon: Monitor, label: 'header.systemMode' },
];

export default function AppearanceToggleDropdown({ className = '', ...props }: HTMLAttributes<HTMLDivElement>) {
    const { appearance, updateAppearance } = useAppearance();
    const { t } = useTrans();
    const CurrentIcon = options.find((o) => o.value === appearance)?.icon ?? Monitor;

    return (
        <div className={className} {...props}>
            <DropdownMenu>
                <DropdownMenuTrigger asChild>
                    <Button variant="ghost" size="icon" className="h-9 w-9 rounded-md">
                        <CurrentIcon className="size-4" />
                        <span className="sr-only">{t('header.appearance')}</span>
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end">
                    {options.map(({ value, icon: Icon, label }) => (
                        <DropdownMenuItem key={value} onClick={() => updateAppearance(value)}>
                            <span className="flex items-center gap-2">
                                <Icon className="size-4" />
                                {t(label)}
                            </span>
                        </DropdownMenuItem>
                    ))}
                </DropdownMenuContent>
            </DropdownMenu>
        </div>
    );
}
